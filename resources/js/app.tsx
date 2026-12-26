import { createInertiaApp } from "@inertiajs/react";
import Commitments from "./pages/commitments";
import Savings from "./pages/savings";
import Imports from "./pages/imports";
import Reconcile from "./pages/reconcile";
import Analytics from "./pages/analytics";
import Debts from "./pages/debts";
import Investments from "./pages/investments";
import Networth from "./pages/networth";
import Calendar from "./pages/calendar";
import Reports from "./pages/reports";
import Recurring from "./pages/recurring";
import Budgets from "./pages/budgets";
import Dashboard from "./pages/dashboard";
import Journal from "./pages/journal";
import Catalog from "./pages/catalog";
import Identity from "./pages/identity";
import Welcome from "./pages/welcome";

void createInertiaApp({
  resolve: (name) =>
    name === "commitments"
      ? Commitments
      : name === "savings"
        ? Savings
        : name === "imports"
          ? Imports
          : name === "reconcile"
            ? Reconcile
            : name === "analytics"
              ? Analytics
              : name === "debts"
                ? Debts
                : name === "investments"
                  ? Investments
                  : name === "networth"
                    ? Networth
                    : name === "calendar"
                      ? Calendar
                      : name === "reports"
                        ? Reports
                        : name === "recurring"
                          ? Recurring
                          : name === "budgets"
                            ? Budgets
                            : name === "dashboard"
                              ? Dashboard
                              : name === "journal"
                                ? Journal
                                : name === "catalog"
                                  ? Catalog
                                  : name === "identity"
                                    ? Identity
                                    : Welcome,
  strictMode: true,
});
