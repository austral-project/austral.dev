/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * lines
 * Puts each line of a text in an element, behind a mask, where the browser breaks it. SplitText measures the words one by one:
 * without the kerning and the negative letter spacing between them, a word could change its line, then come back at the end.
 * The screen readers get the whole text: they join the last word of a line and the first one of the next.
 *
 * @param {HTMLElement} element with a text only
 *
 * @return {{elements: HTMLElement[], revert: Function}}
 */
export default function lines(element)
{
  const text = element.textContent;
  element.textContent = text.trim();
  const node = element.firstChild;
  const range = document.createRange();
  const texts = [];
  let bottom = -Infinity;
  for (const word of node.data.matchAll(/[^ \n\t]+/g))
  {
    range.setStart(node, word.index);
    range.setEnd(node, word.index + word[0].length);
    const box = range.getClientRects()[0];
    if (box.top + box.height / 2 > bottom)
    {
      texts.push([]);
      bottom = box.bottom;
    }
    texts.at(-1).push(word[0]);
  }

  const elements = texts.map((line) => {
    const child = document.createElement("span");
    child.className = "title-line";
    child.textContent = `${line.join(" ")} `;

    return child;
  });
  const whole = document.createElement("span");
  whole.className = "visually-hidden";
  whole.textContent = text.trim();
  element.replaceChildren(whole, ...elements.map((child) => {
    const mask = document.createElement("span");
    mask.className = "title-line-mask";
    mask.setAttribute("aria-hidden", "true");
    mask.append(child);

    return mask;
  }));

  return { elements: elements, revert: () => { element.textContent = text; } };
}
