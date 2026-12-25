import { createInertiaApp } from "@inertiajs/react";
import Dashboard from "./pages/dashboard";
import Journal from "./pages/journal";
import Catalog from "./pages/catalog";
import Identity from "./pages/identity";
import Welcome from "./pages/welcome";

void createInertiaApp({
  resolve: (name) =>
    name === "dashboard"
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
