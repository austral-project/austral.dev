/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import lines from "./lines.js";

const EASE = "expo.out";
// What moves in a row: a part moves whole, nothing in it is shown before the rest
const ROW_PARTS = "dt, .bundle, li";

/**
 * reveal
 * Shows each element with "data-reveal" when it comes on the screen, once. Its value is the movement: "title" (line by line),
 * "code" (as if it was written), "panel" (opens), "capture", "rows", or "up" for the others.
 *
 * @return {void}
 */
export default function reveal()
{
  const elements = [...document.querySelectorAll("[data-reveal]")].filter((element) => !element.closest("[data-hero]"));
  const movements = { title: title, code: code, panel: panel, capture: capture, rows: rows, files: files };
  elements.forEach((element) => {
    const movement = movements[element.dataset.reveal];
    if (movement)
    {
      ScrollTrigger.create({ trigger: element, start: "top 82%", once: true, onEnter: () => movement(element) });
    }
  });

  // Those that arrive together follow one another
  ScrollTrigger.batch(elements.filter((element) => !(element.dataset.reveal in movements)), {
    start: "top 88%",
    once: true,
    onEnter: (batch) => batch.forEach((element, index) => up(element, index * 0.09))
  });
}

/**
 * done
 * The element goes back to its styles.
 *
 * @param {HTMLElement} element
 *
 * @return {void}
 */
function done(element)
{
  element.removeAttribute("data-reveal");
  gsap.set(element, { clearProps: "opacity,transform,translate,rotate,scale,clipPath" });
}

/**
 * up
 *
 * @param {HTMLElement} element
 * @param {number}      delay
 *
 * @return {gsap.core.Tween}
 */
export function up(element, delay = 0)
{
  return gsap.fromTo(element, { y: 36, opacity: 0 }, {
    y: 0,
    opacity: 1,
    duration: 1,
    delay: delay,
    ease: EASE,
    onStart: () => element.classList.add("is-shown"),
    onComplete: () => done(element)
  });
}

/**
 * title
 * The lines come up from behind their baseline.
 *
 * @param {HTMLElement} element
 *
 * @return {gsap.core.Tween}
 */
export function title(element)
{
  const split = lines(element.querySelector(".value"));
  gsap.set(element, { opacity: 1 });

  return gsap.from(split.elements, {
    yPercent: 115,
    duration: 1.1,
    ease: EASE,
    stagger: 0.1,
    onComplete: () => {
      split.revert();
      done(element);
    }
  });
}

/**
 * code
 * The lines are written one after the other.
 *
 * @param {HTMLElement} element
 *
 * @return {gsap.core.Timeline}
 */
export function code(element)
{
  const text = element.querySelector("code");
  const lines = text.textContent.trimEnd().split("\n").length;

  return gsap.timeline({ onComplete: () => done(element) })
    .fromTo(element, { y: 36, opacity: 0 }, { y: 0, opacity: 1, duration: 0.8, ease: EASE })
    .fromTo(text, { clipPath: "inset(0% -100% 100% 0%)" }, {
      clipPath: "inset(0% -100% 0% 0%)",
      duration: Math.min(1.4, lines * 0.09),
      ease: `steps(${lines})`,
      clearProps: "clipPath"
    }, 0.25);
}

/**
 * panel
 * The colored background opens, its capture follows.
 *
 * @param {HTMLElement} element
 *
 * @return {gsap.core.Tween}
 */
function panel(element)
{
  gsap.set(element, { opacity: 1 });

  return gsap.fromTo(element, { clipPath: "inset(100% 0% 0% 0%)" }, {
    clipPath: "inset(0% 0% 0% 0%)",
    duration: 1.2,
    ease: "expo.inOut",
    onComplete: () => done(element)
  });
}

/**
 * capture
 *
 * @param {HTMLElement} element
 *
 * @return {gsap.core.Tween}
 */
export function capture(element)
{
  return gsap.fromTo(element, { y: 90, opacity: 0 }, {
    y: 0,
    opacity: 1,
    duration: 1.3,
    delay: element.closest('[data-reveal="panel"]') ? 0.55 : 0,
    ease: EASE,
    onComplete: () => done(element)
  });
}

/**
 * files
 * The files written by a command, one after the other.
 *
 * @param {HTMLElement} element
 *
 * @return {gsap.core.Tween}
 */
function files(element)
{
  gsap.set(element, { opacity: 1 });

  return gsap.from(element.children, {
    y: 20,
    opacity: 0,
    duration: 0.6,
    delay: 0.9,
    ease: EASE,
    stagger: 0.12,
    clearProps: "opacity,transform,translate,rotate,scale",
    onComplete: () => done(element)
  });
}

/**
 * rows
 * The line of each row is drawn, then its content comes: its name, then each bundle with its version, or each item.
 *
 * @param {HTMLElement} element
 *
 * @return {void}
 */
function rows(element)
{
  const list = [...element.children];
  gsap.set(list, { "--line": 0 });
  gsap.set(list.flatMap((row) => [...row.querySelectorAll(ROW_PARTS)]), { opacity: 0 });
  gsap.set(element, { opacity: 1 });
  element.removeAttribute("data-reveal");

  ScrollTrigger.batch(list, {
    start: "top 92%",
    once: true,
    onEnter: (batch) => batch.forEach((row, index) => gsap.timeline({ delay: index * 0.1 })
      .to(row, { "--line": 1, duration: 1.2, ease: "expo.inOut" })
      .fromTo(row.querySelectorAll(ROW_PARTS), { y: 20, opacity: 0 }, {
        y: 0,
        opacity: 1,
        duration: 0.7,
        ease: EASE,
        stagger: 0.04,
        clearProps: "opacity,transform,translate,rotate,scale"
      }, 0.35))
  });
}
