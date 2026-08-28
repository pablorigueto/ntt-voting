import { StatePanel } from "@/components/state-panel";

export default function NotFound() {
  return (
    <div className="pageContainer pageSection">
      <StatePanel
        actionHref="/questions"
        actionLabel="Ver votações"
        description="O endereço pode estar incorreto ou a pergunta deixou de estar disponível."
        title="Página não encontrada"
      />
    </div>
  );
}
