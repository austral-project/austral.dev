/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * header
 * Small screens: the button opens the menu, a link closes it. The section being read is marked in the menu, and the header has a
 * line as soon as the page moves.
 *
 * @return {Function} to call on each page: marks its sections, and returns a function that stops it
 */
export default function header()
{
  const toggle = document.querySelector("[data-menu-toggle]");
  const menu = document.querySelector("[data-menu]");
  const open = (isOpen) => {
    document.documentElement.classList.toggle("is-menu-open", isOpen);
    toggle.setAttribute("aria-expanded", String(isOpen));
  };
  toggle.addEventListener("click", () => open(toggle.getAttribute("aria-expanded") !== "true"));
  menu.addEventListener("click", (event) => {
    if (event.target.closest("a"))
    {
      open(false);
    }
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && toggle.getAttribute("aria-expanded") === "true")
    {
      open(false);
      toggle.focus();
    }
  });

  const line = () => document.documentElement.classList.toggle("is-scrolled", window.scrollY > 8);
  window.addEventListener("scroll", line, { passive: true });
  line();

  return () => {
    const links = new Map([...menu.querySelectorAll('a[href^="#"]')].map((link) => [link.hash.slice(1), link]));
    // A section without its own link belongs to the last one that has a link
    const sections = new Map();
    let last = null;
    document.querySelectorAll("main section").forEach((section) => {
      last = links.get(section.id) ?? last;
      sections.set(section, last);
    });
    const observer = new IntersectionObserver((entries) => {
      const current = entries.find((entry) => entry.isIntersecting);
      if (current)
      {
        links.forEach((link) => {
          const isCurrent = link === sections.get(current.target);
          link.classList.toggle("current", isCurrent);
          isCurrent ? link.setAttribute("aria-current", "location") : link.removeAttribute("aria-current");
        });
      }
    }, { rootMargin: "-40% 0px -59% 0px" });
    sections.forEach((link, section) => observer.observe(section));

    return () => observer.disconnect();
  };
}
