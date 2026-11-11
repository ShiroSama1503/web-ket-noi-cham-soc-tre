import { Button } from "./Button";

export function Pagination({ page, lastPage, onChange }: { page: number; lastPage: number; onChange: (p: number) => void }) {
  if (!lastPage || lastPage <= 1) return null;
  return (
    <nav aria-label="Phân trang" className="flex items-center justify-center gap-3">
      <Button variant="secondary" disabled={page <= 1} onClick={() => onChange(page - 1)}>← Trang trước</Button>
      <span className="font-semibold text-slate-700">Trang {page}/{lastPage}</span>
      <Button variant="secondary" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>Trang sau →</Button>
    </nav>
  );
}
