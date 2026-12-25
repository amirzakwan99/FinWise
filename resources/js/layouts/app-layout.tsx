import type { ReactNode } from "react";

// The starter's authenticated layout stays unmounted until access control exists.
export default function AppLayout({ children }: { children?: ReactNode }) {
  return (
    <div className="canvas">
      <header>
        <div className="brand">
          <img src="/finwise.png" alt="" width="40" height="36" />
          FinWise
        </div>
      </header>
      <main>{children}</main>
    </div>
  );
}
