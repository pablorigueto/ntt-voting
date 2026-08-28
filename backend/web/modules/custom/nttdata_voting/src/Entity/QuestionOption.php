<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\nttdata_voting\Access\QuestionOptionAccessControlHandler;
use Drupal\nttdata_voting\Form\QuestionOptionDeleteForm;
use Drupal\nttdata_voting\Form\QuestionOptionForm;
use Drupal\nttdata_voting\ListBuilder\QuestionOptionListBuilder;
use Drupal\nttdata_voting\Storage\QuestionOptionStorage;
use Drupal\nttdata_voting\Storage\QuestionOptionStorageSchema;
use Drupal\views\EntityViewsData;

/**
 * Defines an option belonging to a voting question.
 */
#[ContentEntityType(
  id: 'nttdata_question_option',
  label: new TranslatableMarkup('Voting option'),
  label_collection: new TranslatableMarkup('Voting options'),
  label_singular: new TranslatableMarkup('voting option'),
  label_plural: new TranslatableMarkup('voting options'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'title',
  ],
  handlers: [
    'storage' => QuestionOptionStorage::class,
    'storage_schema' => QuestionOptionStorageSchema::class,
    'access' => QuestionOptionAccessControlHandler::class,
    'views_data' => EntityViewsData::class,
    'list_builder' => QuestionOptionListBuilder::class,
    'form' => [
      'default' => QuestionOptionForm::class,
      'add' => QuestionOptionForm::class,
      'edit' => QuestionOptionForm::class,
      'delete' => QuestionOptionDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  admin_permission: 'administer nttdata voting',
  base_table: 'nttdata_question_option',
  links: [
    'edit-form' => '/admin/content/nttdata-voting/options/{nttdata_question_option}/edit',
    'delete-form' => '/admin/content/nttdata-voting/options/{nttdata_question_option}/delete',
  ],
)]
final class QuestionOption extends ContentEntityBase implements QuestionOptionInterface {

  use EntityChangedTrait;

  /**
   * {@inheritdoc}
   */
  public function getQuestionId(): ?int {
    $question_id = $this->get('question_id')->getString();
    return $question_id === '' ? NULL : (int) $question_id;
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): ?QuestionInterface {
    $question = $this->get('question_id')->entity;
    return $question instanceof QuestionInterface ? $question : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setQuestionId(int $question_id): QuestionOptionInterface {
    $this->set('question_id', $question_id);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): string {
    return (string) $this->get('title')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle(string $title): QuestionOptionInterface {
    $this->set('title', trim($title));
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): string {
    return (string) $this->get('description')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setDescription(string $description): QuestionOptionInterface {
    $this->set('description', trim($description));
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getImage(): ?FileInterface {
    $image = $this->get('image_id')->entity;
    return $image instanceof FileInterface ? $image : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getImageAlt(): string {
    return (string) $this->get('image_id')->alt;
  }

  /**
   * {@inheritdoc}
   */
  public function setImageId(?int $file_id): QuestionOptionInterface {
    $this->set('image_id', $file_id);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getWeight(): int {
    return (int) $this->get('weight')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setWeight(int $weight): QuestionOptionInterface {
    $this->set('weight', $weight);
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
  public function setActive(bool $active): QuestionOptionInterface {
    $this->set('active', $active);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    /** @var array<string, \Drupal\Core\Field\BaseFieldDefinition> $fields */
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['id']->setLabel(new TranslatableMarkup('Option ID'));
    $fields['uuid']->setLabel(new TranslatableMarkup('UUID'));

    $fields['question_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Question'))
      ->setSetting('target_type', 'nttdata_question')
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Title'))
      ->setSetting('max_length', 255)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -20,
      ]);

    $fields['description'] = BaseFieldDefinition::create('string_long')
      ->setLabel(new TranslatableMarkup('Description'))
      ->setDisplayOptions('form', [
        'type' => 'string_textarea',
        'weight' => -10,
        'settings' => [
          'rows' => 4,
        ],
      ]);

    $fields['image_id'] = BaseFieldDefinition::create('image')
      ->setLabel(new TranslatableMarkup('Image'))
      ->setSettings([
        'uri_scheme' => 'public',
        'file_directory' => 'nttdata-voting/options',
        'file_extensions' => 'png gif jpg jpeg webp',
        'max_filesize' => '5 MB',
        'max_resolution' => '1920x1920',
        'min_resolution' => '64x64',
        'alt_field' => TRUE,
        'alt_field_required' => TRUE,
        'title_field' => FALSE,
        'title_field_required' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'image_image',
        'weight' => 0,
        'settings' => [
          'preview_image_style' => 'thumbnail',
        ],
      ]);

    $fields['weight'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Weight'))
      ->setDefaultValue(0)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => 10,
      ]);

    $fields['active'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Active'))
      ->setDefaultValue(TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 20,
      ]);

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
