/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * menu
 * Small screens: the button of the header opens the menu. Large screens: the current page is visible in the menu.
 *
 * @return {Function} to call on each page: closes the menu and shows the current page
 */
export default function menu()
{
  const element = document.querySelector("[data-menu]");
  const toggle = document.querySelector("[data-menu-toggle]");
  const open = (isOpen) => {
    document.documentElement.classList.toggle("is-menu-open", isOpen);
    toggle.setAttribute("aria-expanded", String(isOpen));
  };
  toggle.addEventListener("click", () => open(toggle.getAttribute("aria-expanded") !== "true"));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && toggle.getAttribute("aria-expanded") === "true")
    {
      open(false);
      toggle.focus();
    }
  });

  return () => {
    open(false);
    const current = element.querySelector("[aria-current]")?.getBoundingClientRect();
    const area = element.getBoundingClientRect();
    if (current && (current.top < area.top || current.bottom > area.bottom))
    {
      element.scrollTop += current.top - area.top - element.clientHeight / 3;
    }
  };
}
