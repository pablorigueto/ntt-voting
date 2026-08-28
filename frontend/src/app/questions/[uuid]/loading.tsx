import { QuestionDetailSkeleton } from "@/components/question-skeleton";

export default function QuestionLoading() {
  return (
    <div className="pageContainer pageSection">
      <QuestionDetailSkeleton />
    </div>
  );
}
