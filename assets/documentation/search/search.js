/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { DomEventManager } from "@austral/design";
import { refresh } from "../../design/navigation/navigation.js";
import say from "../../design/status/status.js";

const DELAY = 150;

/**
 * search
 * The modal of the search (design system): opened by the button of the header, "Ctrl K" or "/", its results are asked while
 * typing and chosen with the arrows. Their number, or the message without result, is said to the screen readers.
 *
 * @return {void}
 */
export default function search()
{
  const modal = document.getElementById("search");
  const opener = document.querySelector('[data-modal-open="search"]');
  const input = modal.querySelector("[data-search-input]");
  const results = modal.querySelector("[data-search-results]");
  const status = modal.querySelector("[data-search-status]");
  if (/Mac|iPhone|iPad/.test(navigator.platform))
  {
    opener.querySelector(".additional").textContent = "\u2318 K";
  }

  let timer = null;
  let request = null;

  const ask = async () => {
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    try
    {
      const response = await fetch(`${modal.dataset.searchUrl}?${new URLSearchParams({ q: input.value })}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
        signal: signal
      });
      if (!response.ok)
      {
        throw new Error(`HTTP ${response.status}`);
      }
      results.innerHTML = await response.text();
      results.scrollTop = 0;
      refresh(results);
      const count = results.querySelectorAll("a").length;
      say(status, count > 0 ? status.dataset.text.replace("%count%", count) : results.querySelector(".results-empty")?.textContent ?? "");
    }
    catch (error)
    {
      if (!signal.aborted)
      {
        results.textContent = results.dataset.searchError;
        say(status, results.dataset.searchError);
      }
    }
  };

  // The button is a link to the page of the search: the design system opens the modal
  opener.addEventListener("click", (event) => event.preventDefault());
  document.addEventListener("keydown", (event) => {
    const isTyping = event.target.closest("input, textarea, select, [contenteditable]") !== null;
    if ((event.key.toLowerCase() === "k" && (event.ctrlKey || event.metaKey)) || (event.key === "/" && !isTyping))
    {
      event.preventDefault();
      DomEventManager.dispatch("modal::search::open");
      input.select();
    }
  });

  input.addEventListener("input", () => {
    clearTimeout(timer);
    timer = setTimeout(ask, DELAY);
  });
  results.addEventListener("click", (event) => {
    if (event.target.closest("a"))
    {
      DomEventManager.dispatch("modal::search::close");
    }
  }, true);
  modal.addEventListener("keydown", (event) => {
    if (!["ArrowDown", "ArrowUp", "Enter"].includes(event.key))
    {
      return;
    }
    const links = [...results.querySelectorAll("a")];
    const index = links.indexOf(document.activeElement);
    if (event.key === "Enter")
    {
      if (index === -1 && links.length > 0 && document.activeElement === input)
      {
        links[0].click();
      }

      return;
    }
    event.preventDefault();
    const next = index + (event.key === "ArrowDown" ? 1 : -1);
    (next < 0 ? input : links[Math.min(next, links.length - 1)])?.focus();
  });
}
