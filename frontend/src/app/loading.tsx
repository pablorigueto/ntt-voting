import { LoadingFeedback } from "@/components/loading-feedback";

export default function ApplicationLoading() {
  return (
    <LoadingFeedback
      description="Aguarde enquanto preparamos a próxima tela."
      presentation="page"
      title="Carregando"
    />
  );
}
