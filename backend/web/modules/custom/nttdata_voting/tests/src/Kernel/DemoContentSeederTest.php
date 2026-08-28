<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\nttdata_voting\Application\DemoContentSeeder;
use Drupal\nttdata_voting\Application\DemoContentSeederInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the deterministic local demonstration dataset.
 */
#[Group('nttdata_voting')]
#[RunTestsInSeparateProcesses]
final class DemoContentSeederTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'nttdata_voting',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installEntitySchema('nttdata_question');
    $this->installEntitySchema('nttdata_question_option');
    $this->installEntitySchema('nttdata_vote');
    $this->installConfig(['nttdata_voting']);
  }

  /**
   * Tests that rerunning the seed never duplicates its stable records.
   */
  public function testSeedIsIdempotent(): void {
    $seeder = $this->container->get(DemoContentSeederInterface::class);
    $first = $seeder->seed();
    $second = $seeder->seed();

    $this->assertSame(1, $first->usersCreated);
    $this->assertSame(2, $first->questionsCreated);
    $this->assertSame(6, $first->optionsCreated);
    $this->assertSame(9, $first->totalCreated());
    $this->assertSame(0, $second->totalCreated());
    $this->assertDemoUserWasCreated();
    $this->assertDemoQuestionsWereCreated();
    $this->assertDemoImagesWereCreated();
  }

  /**
   * Tests recovery of a missing file and corrupted alt text without duplicates.
   */
  public function testSeedRestoresOptionImage(): void {
    $seeder = $this->container->get(DemoContentSeederInterface::class);
    $seeder->seed();
    $storage = $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question_option');
    $options = $storage->loadMultiple();
    $option = reset($options);
    $this->assertInstanceOf(QuestionOptionInterface::class, $option);
    $option_id = $option->id();
    $this->assertNotNull($option_id);
    $image = $option->getImage();
    $this->assertNotNull($image);
    $image_id = (int) $image->id();
    $uri = $image->getFileUri();
    $this->assertNotNull($uri);

    $option->set('image_id', [
      'target_id' => $image_id,
      'alt' => 'Corrupted alt text',
    ])->save();
    $this->assertTrue(unlink($uri));

    $result = $seeder->seed();
    $this->assertSame(0, $result->totalCreated());
    $storage->resetCache([$option_id]);
    $restored = $storage->load($option_id);
    $this->assertInstanceOf(QuestionOptionInterface::class, $restored);
    $this->assertSame($image_id, (int) $restored->getImage()?->id());
    $this->assertNotSame('Corrupted alt text', $restored->getImageAlt());
    $this->assertFileExists($uri);

    $this->assertCount(1, $this->container->get('entity_type.manager')
      ->getStorage('user')
      ->loadByProperties(['name' => DemoContentSeeder::DEMO_USERNAME]));
    $this->assertCount(2, $this->container->get('entity_type.manager')
      ->getStorage('nttdata_question')
      ->loadMultiple());
    $this->assertCount(6, $storage->loadMultiple());
  }

  /**
   * Asserts that the local account is active and accepts its documented pass.
   */
  private function assertDemoUserWasCreated(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('user');
    $users = $storage->loadByProperties([
      'name' => DemoContentSeeder::DEMO_USERNAME,
    ]);
    $user = reset($users);

    $this->assertInstanceOf(UserInterface::class, $user);
    $this->assertTrue($user->isActive());
    $this->assertTrue($this->container->get('password')->check(
      DemoContentSeeder::DEMO_PASSWORD,
      $user->getPassword(),
    ));
  }

  /**
   * Asserts both result-visibility variants and their options.
   */
  private function assertDemoQuestionsWereCreated(): void {
    $manager = $this->container->get('entity_type.manager');
    $question_storage = $manager->getStorage('nttdata_question');
    $questions = $question_storage->loadByProperties([]);
    $this->assertCount(2, $questions);

    $by_code = [];
    foreach ($questions as $question) {
      $this->assertInstanceOf(QuestionInterface::class, $question);
      $by_code[$question->getCode()] = $question;
    }

    $this->assertTrue($by_code['plataforma-cms']->shouldShowResults());
    $this->assertFalse(
      $by_code['prioridade-arquitetura']->shouldShowResults(),
    );

    $option_storage = $manager->getStorage('nttdata_question_option');
    foreach ($by_code as $question) {
      $options = $option_storage->loadByProperties([
        'question_id' => $question->id(),
      ]);
      $this->assertCount(3, $options);
    }
  }

  /**
   * Asserts that every option has a permanent accessible packaged image.
   */
  private function assertDemoImagesWereCreated(): void {
    $manager = $this->container->get('entity_type.manager');
    $options = $manager->getStorage('nttdata_question_option')->loadMultiple();

    foreach ($options as $option) {
      $this->assertInstanceOf(QuestionOptionInterface::class, $option);
      $image = $option->getImage();
      $this->assertNotNull($image);
      $this->assertTrue($image->isPermanent());
      $this->assertNotSame('', $option->getImageAlt());
      $uri = $image->getFileUri();
      $this->assertNotNull($uri);
      $this->assertFileExists($uri);
    }
  }

}
