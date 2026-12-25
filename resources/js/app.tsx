import { createInertiaApp } from "@inertiajs/react";
import Welcome from "./pages/welcome";

void createInertiaApp({ resolve: () => Welcome, strictMode: true });
