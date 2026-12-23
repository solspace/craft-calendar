import ReactDOM from "react-dom/client";
import { Provider } from "react-redux";

import { mountCalendarTransferMapping, mountCalendarTransferSelect } from "./calendar-transfer";
import { EventBuilder } from "./event-builder";
import { persistStateToInputs } from "./event-builder.persistence";
import { createEventBuilderStore } from "./store/store";
import type { BuilderConfig } from "./types";

const mounted = new Map<HTMLElement, () => void>();

const mountEventBuilder = (container: HTMLElement): void => {
  if (mounted.has(container)) {
    return;
  }

  container.dataset.eventBuilderMounted = "true";

  const configTag = container.querySelector<HTMLScriptElement>("script[data-config]");
  const rootTag = container.querySelector("div[data-root]") as HTMLDivElement;

  const config = JSON.parse(configTag!.textContent) as BuilderConfig;

  const store = createEventBuilderStore(config);
  const root = ReactDOM.createRoot(rootTag);

  const unsubscribe = store.subscribe(() => {
    persistStateToInputs(store, container);
  });
  mounted.set(container, () => {
    unsubscribe();
    root.unmount();
    delete container.dataset.eventBuilderMounted;
  });
  persistStateToInputs(store, container);

  root.render(
    <Provider store={store}>
      <EventBuilder context={config.context} />
    </Provider>,
  );
};

const scanForBuilders = (root: ParentNode = document): void => {
  root
    .querySelectorAll<HTMLElement>("[data-calendar-transfer-select]")
    .forEach(mountCalendarTransferSelect);
  root
    .querySelectorAll<HTMLElement>("[data-calendar-transfer]")
    .forEach(mountCalendarTransferMapping);
  root
    .querySelectorAll<HTMLElement>("[data-event-builder]:not([data-event-builder-mounted])")
    .forEach(mountEventBuilder);
};

const startObserver = (): void => {
  scanForBuilders();

  const observer = new MutationObserver((mutations) => {
    for (const [container, unmount] of mounted) {
      if (!container.isConnected) {
        mounted.delete(container);
        unmount();
      }
    }

    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach((node) => {
        if (!(node instanceof HTMLElement)) {
          return;
        }

        if (node.matches("[data-calendar-transfer-select]")) mountCalendarTransferSelect(node);
        if (node.matches("[data-calendar-transfer]")) mountCalendarTransferMapping(node);
        if (node.matches("[data-event-builder]")) {
          mountEventBuilder(node);
        }

        scanForBuilders(node);
      });
    });
  });

  observer.observe(document.documentElement, { childList: true, subtree: true });
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", startObserver);
} else {
  startObserver();
}
