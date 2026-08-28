<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting_api\Dto\Response;

/**
 * Represents a question and its active public options.
 */
final readonly class QuestionDetailDto implements \JsonSerializable {

  /**
   * Constructs the detailed question DTO.
   *
   * @param string $id
   *   Public question UUID.
   * @param string $question
   *   Question text.
   * @param bool $showResults
   *   Whether result disclosure is configured.
   * @param bool $acceptingVotes
   *   Whether this question currently accepts votes.
   * @param bool $hasVoted
   *   Whether the authenticated user has already voted.
   * @param bool $canVote
   *   Whether the authenticated user may cast a vote now.
   * @param list<\Drupal\nttdata_voting_api\Dto\Response\QuestionOptionDto> $options
   *   Active options in display order.
   */
  public function __construct(
    public string $id,
    public string $question,
    public bool $showResults,
    public bool $acceptingVotes,
    public bool $hasVoted,
    public bool $canVote,
    public array $options,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return array{id: string, question: string, show_results: bool, accepting_votes: bool, has_voted: bool, can_vote: bool, options: list<QuestionOptionDto>}
   *   The serialized detailed question.
   */
  public function jsonSerialize(): array {
    return [
      'id' => $this->id,
      'question' => $this->question,
      'show_results' => $this->showResults,
      'accepting_votes' => $this->acceptingVotes,
      'has_voted' => $this->hasVoted,
      'can_vote' => $this->canVote,
      'options' => $this->options,
    ];
  }

}
