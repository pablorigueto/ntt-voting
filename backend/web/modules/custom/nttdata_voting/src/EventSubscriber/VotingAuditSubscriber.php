<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\EventSubscriber;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\nttdata_voting\Event\QuestionArchivedEvent;
use Drupal\nttdata_voting\Event\VoteCastEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Records administrative domain and configuration changes.
 */
final readonly class VotingAuditSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    private LoggerChannelInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      QuestionArchivedEvent::NAME => 'onQuestionArchived',
      VoteCastEvent::NAME => 'onVoteCast',
      ConfigEvents::SAVE => 'onConfigSave',
    ];
  }

  /**
   * Logs an archived question.
   */
  public function onQuestionArchived(QuestionArchivedEvent $event): void {
    $this->logger->notice('Voting question {question_id} was archived.', [
      'question_id' => $event->question->id(),
    ]);
  }

  /**
   * Logs a successfully recorded vote without exposing personal data.
   */
  public function onVoteCast(VoteCastEvent $event): void {
    $this->logger->info('Vote {vote_id} was recorded for question {question_id}. Request ID: {request_id}.', [
      'vote_id' => $event->vote->id(),
      'question_id' => $event->vote->getQuestionId(),
      'request_id' => $event->correlationId ?? 'not-applicable',
    ]);
  }

  /**
   * Logs changes to the global voting setting.
   */
  public function onConfigSave(ConfigCrudEvent $event): void {
    $config = $event->getConfig();
    if ($config->getName() !== 'nttdata_voting.settings') {
      return;
    }

    $this->logger->notice('Global voting status changed to {status}.', [
      'status' => $config->get('enabled') ? 'enabled' : 'disabled',
    ]);
  }

}
