/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

const KEY = "austral-theme";

/**
 * theme
 * The button of the header changes the theme, light or dark, and the browser keeps it. Without choice (class "auto"), the
 * design system follows the system. The first theme is set by templates/design/theme.html.twig. The button is pressed in the
 * dark theme: the screen readers say it.
 *
 * @return {void}
 */
export default function theme()
{
  const button = document.querySelector("[data-theme-toggle]");
  const { classList } = document.body;
  const press = () => button?.setAttribute("aria-pressed", String(classList.contains("dark")));
  press();
  window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", ({ matches }) => {
    if (classList.contains("auto"))
    {
      classList.toggle("dark", matches);
      press();
    }
  });
  button?.addEventListener("click", () => {
    classList.remove("auto");
    classList.toggle("dark");
    press();
    try
    {
      localStorage.setItem(KEY, classList.contains("dark") ? "dark" : "light");
    }
    catch (error)
    {
      // Storage refused by the browser: the choice is the one of this visit only
    }
  });
}
