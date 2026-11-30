// @vitest-environment jsdom
import { act } from "react";
import { createRoot } from "react-dom/client";
import { expect, it, vi } from "vitest";
import { Dropdown, type Option } from "./dropdown";

it("keeps the current recurrence when reselected and emits a different value once", async () => {
  vi.stubGlobal("IS_REACT_ACT_ENVIRONMENT", true);
  let menu: HTMLElement | undefined;
  let choose: ((option: HTMLElement) => void) | undefined;
  vi.stubGlobal("Garnish", {
    MenuBtn: class {
      readonly menu = { on: vi.fn() };
      showingMenu = false;
      constructor(button: HTMLElement, options: Garnish.MenuBtnOptions) {
        menu = button.nextElementSibling as HTMLElement;
        choose = options.onOptionSelect;
        document.body.append(menu);
      }
      hideMenu() {}
      destroy() {}
    },
  });

  const host = document.createElement("div");
  document.body.append(host);
  const root = createRoot(host);
  const options: Option[] = [
    { value: 0, label: "Years", icon: "year" },
    { value: 2, label: "Weeks", icon: "week" },
  ];
  const onChange = vi.fn();
  const render = (value: number) =>
    act(async () =>
      root.render(
        <Dropdown options={options} label="Repeat interval" value={value} onChange={onChange} />,
      ),
    );

  try {
    await render(2);
    expect(menu?.querySelector(".sel")?.textContent).toBe("Weeks");
    choose?.(menu!.querySelector<HTMLElement>('[data-schedule-value="2"]')!);
    expect(onChange).not.toHaveBeenCalled();

    choose?.(menu!.querySelector<HTMLElement>('[data-schedule-value="0"]')!);
    expect(onChange).toHaveBeenCalledExactlyOnceWith("0");
    await render(0);
    expect(menu?.querySelector(".sel")?.textContent).toBe("Years");
    expect(host.querySelector("button")?.textContent).toBe("Years");
  } finally {
    await act(async () => root.unmount());
    host.remove();
    vi.unstubAllGlobals();
  }
  expect(menu?.isConnected).toBe(false);
});
