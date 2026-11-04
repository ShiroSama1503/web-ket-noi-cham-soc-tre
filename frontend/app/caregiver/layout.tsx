import RoleGuard from "../components/RoleGuard";



export default function CaregiverLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <RoleGuard role="NGUOI_GIU_TRE">
      <div className="min-h-screen bg-slate-50 flex flex-col">
        <main className="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8">
          {children}
        </main>
        <footer className="bg-white border-t border-slate-200 mt-auto">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
            <div className="flex items-center gap-2">
            </div>
          </div>
        </footer>
      </div>
    </RoleGuard>
  );
}
