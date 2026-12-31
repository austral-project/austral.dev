/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import say from "../../design/status/status.js";

/**
 * words
 *
 * @param {string} text
 *
 * @return {string} without accents nor capitals
 */
const words = (text) => text.normalize("NFD").replace(/\p{Diacritic}/gu, "").replace(/[\u2019']/g, " ").toLowerCase();

/**
 * faq
 * The search of the page of the FAQ: only the questions that have every word, in the question or in the answer, stay.
 * Their number is said to the screen readers.
 *
 * @return {void}
 */
export default function faq()
{
  document.querySelectorAll("[data-faq]").forEach((section) => {
    const search = section.querySelector("[data-faq-search]");
    const empty = section.querySelector("[data-faq-empty]");
    const status = section.querySelector("[data-faq-status]");
    const groups = [...section.querySelectorAll("[data-faq-group]")].map((group) => ({
      element: group,
      questions: [...group.querySelectorAll(".card-area")].map((card) => ({ card: card, text: words(card.textContent) }))
    }));
    search.hidden = false;
    search.querySelector("input").addEventListener("input", (event) => {
      const searched = words(event.target.value).split(/\s+/).filter(Boolean);
      let count = 0;
      groups.forEach(({ element, questions }) => {
        const found = questions.filter(({ card, text }) => {
          const isFound = searched.every((word) => text.includes(word));
          card.hidden = !isFound;

          return isFound;
        });
        element.hidden = found.length === 0;
        count += found.length;
      });
      section.classList.toggle("is-searched", searched.length > 0);
      empty.textContent = count === 0 ? empty.dataset.text : "";
      say(status, searched.length > 0 && count > 0 ? status.dataset.text.replace("%count%", count) : empty.textContent);
    });
  });
}
