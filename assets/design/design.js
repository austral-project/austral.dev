/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Config, Hook, Loader } from "@austral/design";
import navigation from "./navigation/navigation.js";
import theme from "./theme/theme.js";

/**
 * design
 * Starts the design system: its components, and its pages loaded in AJAX (module ReloadTrigger).
 *
 * @param {Function} page the scripts of the content, started on each page; it returns a function that stops them
 *
 * @return {void}
 */
export default function design(page)
{
  let stop = null;
  // The theme is chosen by the browser: the class of the new page must not replace it
  Config.bodyPreserveClasses = [...Config.bodyPreserveClasses, "auto", "dark"];
  theme();
  navigation();

  Hook.register("page.init.start", () => {
    stop?.();
    stop = null;
  });
  Hook.register("page.init.end", () => {
    stop = page();
  });
  Loader.initialize();
}
