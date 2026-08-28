<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Functional;

use Drupal\Core\Url;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\nttdata_voting\Entity\Vote;
use Drupal\nttdata_voting\Repository\QuestionOptionRepositoryInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\TestFileCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the voting administration forms and permissions.
 */
#[Group('nttdata_voting')]
#[RunTestsInSeparateProcesses]
final class VotingAdministrationTest extends BrowserTestBase {

  use TestFileCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'nttdata_voting'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->drupalPlaceBlock('local_actions_block');
  }

  /**
   * Tests that an account without permissions cannot access administration.
   */
  public function testAdministrationRequiresPermission(): void {
    $account = $this->drupalCreateUser();
    $this->drupalLogin($account);

    $this->drupalGet(Url::fromRoute('entity.nttdata_question.collection'));
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet(Url::fromRoute('nttdata_voting.settings'));
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests the complete administrative workflow and deletion protection.
   */
  public function testManagerCanConfigureQuestionAndOptions(): void {
    $account = $this->drupalCreateUser([
      'access content',
      'manage nttdata voting questions',
      'delete nttdata voting content',
      'administer nttdata voting settings',
    ]);
    $this->drupalLogin($account);

    $this->drupalGet(Url::fromRoute('entity.nttdata_question.add_form'));
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'code[0][value]' => 'favorite-color',
      'question[0][value]' => 'What is your favorite color?',
      'show_results[value]' => TRUE,
    ], 'Save');
    $this->assertSession()->statusMessageContains(
      'Question What is your favorite color? has been created.',
    );

    $question = $this->loadQuestionByCode('favorite-color');
    $this->assertSession()->addressEquals(Url::fromRoute(
      'nttdata_voting.question_options',
      ['nttdata_question' => $question->id()],
    ));
    $this->clickLink('Add voting option');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'files[image_id_0]' => $this->getTestFilePath('text', 'text-0.txt'),
    ], 'Upload');
    $this->assertSession()->pageTextContains(
      'Only files with the following extensions are allowed: png gif jpg jpeg webp.',
    );

    $this->submitForm([
      'title[0][value]' => 'Blue',
      'description[0][value]' => 'The blue option.',
      'weight[0][value]' => 10,
      'active[value]' => TRUE,
    ], 'Save');
    $this->assertSession()->statusMessageContains('Option Blue has been created.');

    $blue_option = $this->loadOnlyOption($question);
    $this->assertSame(10, $blue_option->getWeight());

    $this->clickLink('Add voting option');
    $this->submitForm([
      'files[image_id_0]' => $this->getTestFilePath('image', 'image-1.png'),
    ], 'Upload');
    $this->submitForm([
      'title[0][value]' => 'Green',
      'description[0][value]' => 'The green option.',
      'image_id[0][alt]' => 'Green voting option',
      'weight[0][value]' => -10,
      'active[value]' => TRUE,
    ], 'Save');
    $this->assertSession()->statusMessageContains('Option Green has been created.');

    $options = $this->container
      ->get(QuestionOptionRepositoryInterface::class)
      ->findByQuestion((int) $question->id());
    $this->assertCount(2, $options);
    $this->assertSame(['Green', 'Blue'], array_map(
      static fn (QuestionOptionInterface $option): string => $option->getTitle(),
      $options,
    ));
    $this->assertNotNull($options[0]->getImage());
    $this->assertSame(
      'Green voting option',
      $options[0]->get('image_id')->first()?->get('alt')->getString(),
    );

    $this->drupalGet(Url::fromRoute('nttdata_voting.settings'));
    $this->submitForm(['enabled' => FALSE], 'Save configuration');
    $this->assertFalse((bool) $this->config('nttdata_voting.settings')->get('enabled'));

    $this->drupalGet(Url::fromRoute('nttdata_voting.question_archive', [
      'nttdata_question' => $question->id(),
    ]));
    $this->submitForm([], 'Archive');
    $question_id = (int) $question->id();
    $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question')
      ->resetCache([$question_id]);
    $this->assertFalse($this->loadQuestionByCode('favorite-color')->isActive());

    Vote::create([
      'question_id' => $question->id(),
      'option_id' => $blue_option->id(),
      'voter_id' => $account->id(),
      'idempotency_key' => 'admin-protection-test',
      'request_hash' => hash('sha256', 'admin-protection-test'),
    ])->save();

    $this->drupalGet($question->toUrl('delete-form'));
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalGet($blue_option->toUrl('delete-form'));
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Loads one question by its stable code.
   */
  private function loadQuestionByCode(string $code): QuestionInterface {
    $questions = $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question')
      ->loadByProperties(['code' => $code]);
    $question = reset($questions);
    $this->assertInstanceOf(QuestionInterface::class, $question);

    return $question;
  }

  /**
   * Loads the only option belonging to a question.
   */
  private function loadOnlyOption(QuestionInterface $question): QuestionOptionInterface {
    $options = $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question_option')
      ->loadByProperties(['question_id' => $question->id()]);
    $this->assertCount(1, $options);
    $option = reset($options);
    $this->assertInstanceOf(QuestionOptionInterface::class, $option);

    return $option;
  }

  /**
   * Gets the real path of a generated test fixture.
   */
  private function getTestFilePath(string $type, string $filename): string {
    foreach ($this->getTestFiles($type) as $file) {
      /** @var object{uri: string} $file */
      if (basename($file->uri) !== $filename) {
        continue;
      }

      $path = $this->container->get('file_system')->realpath($file->uri);
      if ($path === FALSE) {
        break;
      }

      return $path;
    }

    throw new \LogicException(sprintf('Test fixture %s was not found.', $filename));
  }

}
