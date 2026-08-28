<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\nttdata_voting\Storage\VoteStorageSchema;
use Drupal\user\UserInterface;
use Drupal\views\EntityViewsData;

/**
 * Defines an immutable vote cast by an authenticated Drupal user.
 */
#[ContentEntityType(
  id: 'nttdata_vote',
  label: new TranslatableMarkup('Vote'),
  label_collection: new TranslatableMarkup('Votes'),
  label_singular: new TranslatableMarkup('vote'),
  label_plural: new TranslatableMarkup('votes'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
  ],
  handlers: [
    'storage_schema' => VoteStorageSchema::class,
    'views_data' => EntityViewsData::class,
    'list_builder' => EntityListBuilder::class,
  ],
  admin_permission: 'administer nttdata voting',
  base_table: 'nttdata_vote',
  constraints: [
    'OptionBelongsToQuestion' => [],
  ],
)]
final class Vote extends ContentEntityBase implements VoteInterface {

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
  public function getOptionId(): ?int {
    $option_id = $this->get('option_id')->getString();
    return $option_id === '' ? NULL : (int) $option_id;
  }

  /**
   * {@inheritdoc}
   */
  public function getOption(): ?QuestionOptionInterface {
    $option = $this->get('option_id')->entity;
    return $option instanceof QuestionOptionInterface ? $option : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getVoterId(): ?int {
    $voter_id = $this->get('voter_id')->getString();
    return $voter_id === '' ? NULL : (int) $voter_id;
  }

  /**
   * {@inheritdoc}
   */
  public function getVoter(): ?UserInterface {
    $voter = $this->get('voter_id')->entity;
    return $voter instanceof UserInterface ? $voter : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getIdempotencyKey(): string {
    return (string) $this->get('idempotency_key')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getRequestHash(): string {
    return (string) $this->get('request_hash')->value;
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
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);

    if ($this->isNew()) {
      return;
    }

    throw new \LogicException('Recorded votes are immutable.');
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    /** @var array<string, \Drupal\Core\Field\BaseFieldDefinition> $fields */
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['id']->setLabel(new TranslatableMarkup('Vote ID'));
    $fields['uuid']->setLabel(new TranslatableMarkup('UUID'));

    $fields['question_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Question'))
      ->setSetting('target_type', 'nttdata_question')
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['option_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Option'))
      ->setSetting('target_type', 'nttdata_question_option')
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['voter_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Voter'))
      ->setSetting('target_type', 'user')
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['idempotency_key'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Idempotency key'))
      ->setSetting('max_length', 64)
      ->setSetting('is_ascii', TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    $fields['request_hash'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Request hash'))
      ->setSetting('max_length', 64)
      ->setSetting('is_ascii', TRUE)
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE)
      ->addPropertyConstraints('value', [
        'Regex' => [
          'pattern' => '/^[a-f0-9]{64}$/',
          'message' => new TranslatableMarkup('The request hash must be a lowercase SHA-256 hash.'),
        ],
      ]);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setRequired(TRUE)
      ->setStorageRequired(TRUE);

    return $fields;
  }

}
