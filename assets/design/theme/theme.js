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
 * design system follows the system. The first theme is set by templates/design/theme.html.twig.
 *
 * @return {void}
 */
export default function theme()
{
  document.querySelector("[data-theme-toggle]")?.addEventListener("click", () => {
    const { classList } = document.body;
    classList.remove("auto");
    classList.toggle("dark");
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
