<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\nttdata_voting\Access\QuestionAccessControlHandler;
use Drupal\nttdata_voting\Form\QuestionDeleteForm;
use Drupal\nttdata_voting\Form\QuestionForm;
use Drupal\nttdata_voting\ListBuilder\QuestionListBuilder;
use Drupal\nttdata_voting\Routing\QuestionRouteProvider;
use Drupal\nttdata_voting\Storage\QuestionStorageSchema;
use Drupal\user\EntityOwnerTrait;
use Drupal\views\EntityViewsData;

/**
 * Defines a voting question.
 */
#[ContentEntityType(
  id: 'nttdata_question',
  label: new TranslatableMarkup('Voting question'),
  label_collection: new TranslatableMarkup('Voting questions'),
  label_singular: new TranslatableMarkup('voting question'),
  label_plural: new TranslatableMarkup('voting questions'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'question',
    'owner' => 'uid',
  ],
  handlers: [
    'storage_schema' => QuestionStorageSchema::class,
    'access' => QuestionAccessControlHandler::class,
    'views_data' => EntityViewsData::class,
    'list_builder' => QuestionListBuilder::class,
    'form' => [
      'default' => QuestionForm::class,
      'add' => QuestionForm::class,
      'edit' => QuestionForm::class,
      'delete' => QuestionDeleteForm::class,
    ],
    'route_provider' => [
      'html' => QuestionRouteProvider::class,
    ],
  ],
  admin_permission: 'administer nttdata voting',
  collection_permission: 'manage nttdata voting questions',
  base_table: 'nttdata_question',
  links: [
    'canonical' => '/voting/{nttdata_question}',
    'add-form' => '/admin/content/nttdata-voting/questions/add',
    'edit-form' => '/admin/content/nttdata-voting/questions/{nttdata_question}/edit',
    'delete-form' => '/admin/content/nttdata-voting/questions/{nttdata_question}/delete',
    'collection' => '/admin/content/nttdata-voting/questions',
  ],
)]
final class Question extends ContentEntityBase implements QuestionInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public function getCode(): string {
    return (string) $this->get('code')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setCode(string $code): QuestionInterface {
    $this->set('code', strtolower(trim($code)));
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): string {
    return (string) $this->get('question')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setQuestion(string $question): QuestionInterface {
    $this->set('question', trim($question));
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isActive(): bool {
    return (bool) $this->get('active')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setActive(bool $active): QuestionInterface {
    $this->set('active', $active);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function shouldShowResults(): bool {
    return (bool) $this->get('show_results')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setShowResults(bool $show_results): QuestionInterface {
    $this->set('show_results', $show_results);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getCreatedTime(): int {
    return (int) $this->get('created')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setCreatedTime(int $timestamp): QuestionInterface {
    $this->set('created', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);
    $this->setCode($this->getCode());
    $this->setQuestion($this->getQuestion());
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    /** @var array<string, \Drupal\Core\Field\BaseFieldDefinition> $fields */
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields += static::ownerBaseFieldDefinitions($entity_type);

    $fields['id']->setLabel(new TranslatableMarkup('Question ID'));
    $fields['uuid']->setLabel(new TranslatableMarkup('UUID'));

    $fields['code'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Code'))
      ->setDescription(new TranslatableMarkup('Stable machine-readable code.'))
      ->setSetting('max_length', 64)
      ->setSetting('is_ascii', TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->addConstraint('UniqueField')
      ->addPropertyConstraints('value', [
        'Regex' => [
          'pattern' => '/^[a-z0-9][a-z0-9_-]*$/',
          'message' => new TranslatableMarkup('The code may contain lowercase letters, numbers, underscores, and hyphens.'),
        ],
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -20,
      ]);

    $fields['question'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Question'))
      ->setSetting('max_length', 500)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -10,
      ]);

    $fields['active'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Active'))
      ->setDefaultValue(TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['show_results'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Show results'))
      ->setDefaultValue(TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 0,
      ]);

    $fields['uid']
      ->setLabel(new TranslatableMarkup('Author'))
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Changed'))
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    return $fields;
  }

}
