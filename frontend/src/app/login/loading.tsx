import { LoadingFeedback } from "@/components/loading-feedback";

export default function LoginLoading() {
  return (
    <LoadingFeedback
      description="Estamos verificando sua sessão com segurança."
      presentation="page"
      title="Preparando o acesso"
    />
  );
}
