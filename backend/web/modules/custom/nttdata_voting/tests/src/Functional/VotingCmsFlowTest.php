<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Functional;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Core\Url;
use Drupal\nttdata_voting\Entity\Question;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOption;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Repository\VoteRepositoryInterface;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the authenticated voting flow inside Drupal.
 */
#[Group('nttdata_voting')]
#[RunTestsInSeparateProcesses]
final class VotingCmsFlowTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['nttdata_voting'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests that anonymous users cannot access a voting page.
   */
  public function testAnonymousUserCannotVote(): void {
    $question = $this->createQuestion(1, 'anonymous-blocked');
    $this->createOption($question, 'Only option');

    $this->drupalGet($this->votingUrl($question));
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests CSRF protection, a successful vote, and visible results.
   */
  public function testAuthenticatedUserVotesOnceAndSeesResults(): void {
    $account = $this->drupalCreateUser(['access content']);
    $question = $this->createQuestion((int) $account->id(), 'visible-results');
    $first_option = $this->createOption($question, 'Blue', 10);
    $this->createOption($question, 'Green', -10);
    $this->drupalLogin($account);

    $this->drupalGet($this->votingUrl($question));
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('option_id');
    $this->assertSession()->buttonExists('Vote');
    $this->assertSession()->elementExists('css', 'input[name="form_token"]')
      ->setValue('invalid token');
    $this->submitForm(['option_id' => $first_option->id()], 'Vote');
    $this->assertSession()->pageTextContains('The form has become outdated.');
    $this->assertFalse($this->voteRepository()->existsForQuestionAndVoter(
      (int) $question->id(),
      (int) $account->id(),
    ));

    $this->drupalGet($this->votingUrl($question));
    $this->submitForm(['option_id' => $first_option->id()], 'Vote');
    $this->assertSession()->statusMessageContains('Your vote for Blue was recorded.');
    $this->assertSession()->pageTextContains('You have already voted on this question.');
    $this->assertSession()->fieldNotExists('option_id');
    $this->assertSession()->elementExists('xpath', '//h2[normalize-space()="Results"]');
    $this->assertSession()->pageTextContains('1 vote');
    $this->assertSession()->pageTextContains('100.00%');
    $this->assertTrue($this->voteRepository()->existsForQuestionAndVoter(
      (int) $question->id(),
      (int) $account->id(),
    ));
  }

  /**
   * Tests that hidden results are never rendered after voting.
   */
  public function testHiddenResultsRemainPrivateAfterVote(): void {
    $account = $this->drupalCreateUser(['access content']);
    $question = $this->createQuestion(
      (int) $account->id(),
      'hidden-results',
      FALSE,
    );
    $option = $this->createOption($question, 'Private option');
    $this->drupalLogin($account);

    $this->drupalGet($this->votingUrl($question));
    $this->submitForm(['option_id' => $option->id()], 'Vote');

    $this->assertSession()->statusMessageContains('Your vote for Private option was recorded.');
    $this->assertSession()->elementNotExists('xpath', '//h2[normalize-space()="Results"]');
    $this->assertSession()->pageTextNotContains('100.00%');
  }

  /**
   * Tests global shutdown, archival, and independent admin access.
   */
  public function testUnavailableVotingDoesNotBlockAdministration(): void {
    $account = $this->drupalCreateUser([
      'access content',
      'manage nttdata voting questions',
    ]);
    $question = $this->createQuestion((int) $account->id(), 'availability');
    $this->createOption($question, 'Only option');
    $this->drupalLogin($account);

    $this->container->get('config.factory')
      ->getEditable('nttdata_voting.settings')
      ->set('enabled', FALSE)
      ->save();
    $this->drupalGet($this->votingUrl($question));
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet(Url::fromRoute('entity.nttdata_question.collection'));
    $this->assertSession()->statusCodeEquals(200);

    $this->container->get('config.factory')
      ->getEditable('nttdata_voting.settings')
      ->set('enabled', TRUE)
      ->save();
    $question->setActive(FALSE)->save();
    $this->drupalGet($this->votingUrl($question));
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests server-side rejection of a tampered option identifier.
   */
  public function testTamperedOptionIsRejected(): void {
    $account = $this->drupalCreateUser(['access content']);
    $question = $this->createQuestion((int) $account->id(), 'tampered');
    $this->createOption($question, 'Valid option');
    $other_question = $this->createQuestion((int) $account->id(), 'other');
    $other_option = $this->createOption($other_question, 'Injected option');
    $this->drupalLogin($account);

    $this->drupalGet($this->votingUrl($question));
    $driver = $this->getSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $client = $driver->getClient();
    $form = $client->getCrawler()->selectButton('Vote')->form();
    $values = $form->getPhpValues();
    $values['option_id'] = $other_option->id();
    $client->request(
      $form->getMethod(),
      $form->getUri(),
      $values,
      $form->getPhpFiles(),
    );

    $this->assertSession()->pageTextContains('is not allowed.');
    $this->assertFalse($this->voteRepository()->existsForQuestionAndVoter(
      (int) $question->id(),
      (int) $account->id(),
    ));
  }

  /**
   * Creates and persists a question.
   */
  private function createQuestion(
    int $owner_id,
    string $code,
    bool $show_results = TRUE,
  ): QuestionInterface {
    $question = Question::create([
      'code' => $code,
      'question' => sprintf('Question %s?', $code),
      'show_results' => $show_results,
      'uid' => $owner_id,
    ]);
    $question->save();

    return $question;
  }

  /**
   * Creates and persists a question option.
   */
  private function createOption(
    QuestionInterface $question,
    string $title,
    int $weight = 0,
  ): QuestionOptionInterface {
    $option = QuestionOption::create([
      'question_id' => $question->id(),
      'title' => $title,
      'weight' => $weight,
    ]);
    $option->save();

    return $option;
  }

  /**
   * Builds the canonical CMS voting URL.
   */
  private function votingUrl(QuestionInterface $question): Url {
    return Url::fromRoute('entity.nttdata_question.canonical', [
      'nttdata_question' => $question->id(),
    ]);
  }

  /**
   * Gets the vote repository.
   */
  private function voteRepository(): VoteRepositoryInterface {
    return $this->container->get(VoteRepositoryInterface::class);
  }

}
