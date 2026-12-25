import type { ReactNode } from "react";

export default function AppLayout({
  children,
  actions,
}: {
  children?: ReactNode;
  actions?: ReactNode;
}) {
  return (
    <div className="canvas">
      <header>
        <div className="brand">
          <img src="/finwise.png" alt="" width="40" height="36" />
          FinWise
        </div>
        {actions}
      </header>
      <main className="identity">{children}</main>
    </div>
  );
}
