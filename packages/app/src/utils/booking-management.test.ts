// @vitest-environment jsdom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { runInNewContext } from "node:vm";
import { expect, it, vi } from "vitest";

it("initializes each booking management form once when Craft emits its script twice", async () => {
  const templates = resolve(import.meta.dirname, "../../../plugin/src/templates/bookings");
  const source = readFileSync(resolve(templates, "_manage-form.twig"), "utf8");
  const script = source
    .split("{% js at endBody %}")[1]
    .split("{% endjs %}")[0]
    .replace(
      "{% include 'calendar/bookings/_time-slots-js' %}",
      readFileSync(resolve(templates, "_time-slots-js.twig"), "utf8"),
    )
    .replace(/{{\s*('.*?')\|t\('calendar'\)\|json_encode\|raw\s*}}/g, "$1");

  const fixture = document.implementation.createHTMLDocument();
  const page = fixture.body;
  page.innerHTML = `
    <article class="calendar-manage">
      <div data-management-chooser hidden>
        <input type="radio" name="action" value="reschedule" checked>
        <input type="radio" name="action" value="cancel">
      </div>
      <form data-management-reschedule data-management-action="reschedule" data-slots-url="/slots">
        <input type="hidden" name="bookingKey" value="demo">
        <input type="date" value="2026-12-25">
        <div><div class="booking-times-options"></div></div>
        <p hidden></p>
        <p data-management-feedback></p>
        <button type="submit" disabled>Request new time</button>
      </form>
      <form data-management-action="cancel"></form>
    </article>`;
  const slots = [{ start: "2026-12-25T09:00:00-06:00", label: "9:00am – 9:30am" }];
  const fetch = vi.fn().mockResolvedValue({ ok: true, json: async () => ({ slots }) });
  const context = {
    document: fixture,
    location: { href: "https://example.test/manage" },
    fetch,
    URL,
    AbortController,
  };
  runInNewContext(script, context);
  runInNewContext(script, context);

  await vi.waitFor(() => expect(page.querySelectorAll('input[name="start"]')).toHaveLength(1));
  expect(fetch).toHaveBeenCalledTimes(1);
  const reschedule = page.querySelector<HTMLFormElement>("[data-management-reschedule]")!;
  const cancel = page.querySelector<HTMLFormElement>('[data-management-action="cancel"]')!;
  expect(reschedule.hidden).toBe(false);
  expect(cancel.hidden).toBe(true);

  const time = reschedule.querySelector<HTMLInputElement>('input[name="start"]')!;
  time.click();
  expect(reschedule.querySelector("button")?.disabled).toBe(false);
  page.querySelector<HTMLInputElement>('input[value="cancel"]')!.click();
  expect(reschedule.hidden).toBe(true);
  expect(cancel.hidden).toBe(false);

  const date = reschedule.querySelector<HTMLInputElement>('input[type="date"]')!;
  date.value = "2026-12-26";
  date.dispatchEvent(new Event("change"));
  await vi.waitFor(() => expect(page.querySelectorAll('input[name="start"]')).toHaveLength(1));
  expect(fetch).toHaveBeenCalledTimes(2);
  expect(reschedule.querySelector("button")?.disabled).toBe(true);
});
