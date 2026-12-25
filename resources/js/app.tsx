import { createInertiaApp } from "@inertiajs/react";
import Identity from "./pages/identity";
import Welcome from "./pages/welcome";

void createInertiaApp({
  resolve: (name) => (name === "identity" ? Identity : Welcome),
  strictMode: true,
});
