<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\nttdata_voting\Entity\QuestionInterface;
use Drupal\nttdata_voting\Entity\QuestionOptionInterface;
use Drupal\user\UserInterface;

/**
 * Creates a deterministic, idempotent local demonstration dataset.
 */
final readonly class DemoContentSeeder implements DemoContentSeederInterface {

  public const DEMO_USERNAME = 'voter_demo';

  public const DEMO_PASSWORD = 'VoterDemo!2026';

  public const DEMO_EMAIL = 'voter.demo@example.test';

  /**
   * Stable questions and options used only in local demonstrations.
   *
   * @var list<array<string, mixed>>
   * @phpstan-var list<array{
   *   code: string,
   *   question: string,
   *   show_results: bool,
   *   options: list<array{
   *     title: string,
   *     description: string,
   *     image: string,
   *     image_alt: string
   *   }>
   * }>
   */
  private const QUESTIONS = [
    [
      'code' => 'plataforma-cms',
      'question' => 'Qual tecnologia voce escolheria para uma plataforma de conteudo?',
      'show_results' => TRUE,
      'options' => [
        [
          'title' => 'Drupal 11',
          'description' => 'CMS extensivel com entidades, cache e APIs maduras.',
          'image' => 'drupal-11.png',
          'image_alt' => 'Cartoes de conteudo conectados em uma plataforma digital.',
        ],
        [
          'title' => 'Symfony',
          'description' => 'Framework PHP orientado a componentes e boas praticas.',
          'image' => 'symfony.png',
          'image_alt' => 'Componentes modulares interligados em uma arquitetura.',
        ],
        [
          'title' => 'Next.js',
          'description' => 'Framework React para experiencias web desacopladas.',
          'image' => 'nextjs.png',
          'image_alt' => 'Camadas de interfaces web modernas sobrepostas.',
        ],
      ],
    ],
    [
      'code' => 'prioridade-arquitetura',
      'question' => 'Qual qualidade arquitetural deve receber atencao primeiro?',
      'show_results' => FALSE,
      'options' => [
        [
          'title' => 'Seguranca',
          'description' => 'Protecao de dados, autorizacao e menor privilegio.',
          'image' => 'seguranca.png',
          'image_alt' => 'Escudo protegendo uma rede de sistemas conectados.',
        ],
        [
          'title' => 'Performance',
          'description' => 'Uso eficiente de banco, cache e recursos computacionais.',
          'image' => 'performance.png',
          'image_alt' => 'Indicador de velocidade sobre fluxos de dados.',
        ],
        [
          'title' => 'Manutenibilidade',
          'description' => 'Codigo coeso, testavel e simples de evoluir.',
          'image' => 'manutenibilidade.png',
          'image_alt' => 'Blocos de software organizados em uma estrutura modular.',
        ],
      ],
    ],
  ];

  /**
   * Constructs the seeder.
   */
  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private DemoOptionImageProvisionerInterface $imageProvisioner,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function seed(): DemoContentSeedResult {
    $this->imageProvisioner->prepareDestination();
    [$user, $user_created] = $this->ensureDemoUser();
    $questions_created = 0;
    $options_created = 0;

    foreach (self::QUESTIONS as $definition) {
      [$question, $question_created] = $this->ensureQuestion(
        $definition,
        $user,
      );
      $questions_created += (int) $question_created;
      $options_created += $this->ensureOptions(
        $question,
        $definition['options'],
      );
    }

    return new DemoContentSeedResult(
      usersCreated: (int) $user_created,
      questionsCreated: $questions_created,
      optionsCreated: $options_created,
    );
  }

  /**
   * Loads or creates the local demonstration voter.
   *
   * @return array{0: \Drupal\user\UserInterface, 1: bool}
   *   The user and whether it was created.
   */
  private function ensureDemoUser(): array {
    $storage = $this->storage('user');
    $existing = $storage->loadByProperties(['name' => self::DEMO_USERNAME]);
    $user = reset($existing);
    if ($user instanceof UserInterface) {
      return [$user, FALSE];
    }

    $user = $storage->create([
      'name' => self::DEMO_USERNAME,
      'mail' => self::DEMO_EMAIL,
      'pass' => self::DEMO_PASSWORD,
      'status' => 1,
    ]);
    if (!$user instanceof UserInterface) {
      throw new \LogicException('The user storage returned an invalid entity.');
    }

    $user->save();
    return [$user, TRUE];
  }

  /**
   * Loads or creates one stable demonstration question.
   *
   * @param array<string, mixed> $definition
   *   The stable question definition.
   * @param \Drupal\user\UserInterface $owner
   *   The question owner.
   *
   * @phpstan-param array{
   *   code: string,
   *   question: string,
   *   show_results: bool,
   *   options: list<array{
   *     title: string,
   *     description: string,
   *     image: string,
   *     image_alt: string
   *   }>
   * } $definition
   *
   * @return array{0: \Drupal\nttdata_voting\Entity\QuestionInterface, 1: bool}
   *   The question and whether it was created.
   */
  private function ensureQuestion(
    array $definition,
    UserInterface $owner,
  ): array {
    $storage = $this->storage('nttdata_question');
    $existing = $storage->loadByProperties(['code' => $definition['code']]);
    $question = reset($existing);
    if ($question instanceof QuestionInterface) {
      return [$question, FALSE];
    }

    $question = $storage->create([
      'code' => $definition['code'],
      'question' => $definition['question'],
      'active' => TRUE,
      'show_results' => $definition['show_results'],
      'uid' => $owner->id(),
    ]);
    if (!$question instanceof QuestionInterface) {
      throw new \LogicException('The question storage returned an invalid entity.');
    }

    $question->save();
    return [$question, TRUE];
  }

  /**
   * Creates the missing options of one demonstration question.
   *
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface $question
   *   The parent question.
   * @param array $definitions
   *   Stable option definitions.
   *
   * @phpstan-param list<array{
   *   title: string,
   *   description: string,
   *   image: string,
   *   image_alt: string
   * }> $definitions
   */
  private function ensureOptions(
    QuestionInterface $question,
    array $definitions,
  ): int {
    $storage = $this->storage('nttdata_question_option');
    $created = 0;

    foreach ($definitions as $weight => $definition) {
      $created += (int) $this->ensureOption(
        $storage,
        $question,
        $definition,
        $weight,
      );
    }

    return $created;
  }

  /**
   * Creates one option when its stable title is not present.
   *
   * @param \Drupal\Core\Entity\EntityStorageInterface $storage
   *   The option entity storage.
   * @param \Drupal\nttdata_voting\Entity\QuestionInterface $question
   *   The parent question.
   * @param array $definition
   *   The option definition.
   * @param int $weight
   *   The stable display weight.
   *
   * @phpstan-param array{
   *   title: string,
   *   description: string,
   *   image: string,
   *   image_alt: string
   * } $definition
   */
  private function ensureOption(
    EntityStorageInterface $storage,
    QuestionInterface $question,
    array $definition,
    int $weight,
  ): bool {
    $existing = $storage->loadByProperties([
      'question_id' => $question->id(),
      'title' => $definition['title'],
    ]);
    $option = reset($existing);
    if ($option instanceof QuestionOptionInterface) {
      $this->synchronizeOptionImage($option, $definition);
      return FALSE;
    }

    $option = $storage->create([
      'question_id' => $question->id(),
      'title' => $definition['title'],
      'description' => $definition['description'],
      'weight' => $weight,
      'active' => TRUE,
      'image_id' => $this->imageProvisioner->provision(
        $definition['image'],
        $definition['image_alt'],
      ),
    ]);
    if (!$option instanceof ContentEntityInterface) {
      throw new \LogicException('The option storage returned an invalid entity.');
    }

    $option->save();
    return TRUE;
  }

  /**
   * Keeps an existing option image usable after a database-only restoration.
   *
   * @param \Drupal\nttdata_voting\Entity\QuestionOptionInterface $option
   *   The existing option.
   * @param array{image: string, image_alt: string} $definition
   *   The image definition.
   */
  private function synchronizeOptionImage(
    QuestionOptionInterface $option,
    array $definition,
  ): void {
    $field_value = $this->imageProvisioner->provision(
      $definition['image'],
      $definition['image_alt'],
    );
    if ($this->hasImageFieldValue($option, $field_value)) {
      return;
    }

    $option->set('image_id', $field_value);
    $option->save();
  }

  /**
   * Checks whether an option already references the expected accessible image.
   *
   * @param \Drupal\nttdata_voting\Entity\QuestionOptionInterface $option
   *   The option to inspect.
   * @param array{target_id: int, alt: string} $field_value
   *   The expected image field value.
   */
  private function hasImageFieldValue(
    QuestionOptionInterface $option,
    array $field_value,
  ): bool {
    return (int) $option->getImage()?->id() === $field_value['target_id']
      && $option->getImageAlt() === $field_value['alt'];
  }

  /**
   * Returns one entity storage.
   */
  private function storage(string $entity_type_id): EntityStorageInterface {
    return $this->entityTypeManager->getStorage($entity_type_id);
  }

}
