/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import "./documentation.scss";
import design from "../design/design.js";
import code from "./code/code.js";
import menu from "./menu/menu.js";
import search from "./search/search.js";
import summary from "./summary/summary.js";

// Scripts of doc.austral.dev, loaded with "defer". Everything can be read without them.
const showMenu = menu();
search();
design(() => {
  showMenu();
  code();

  return summary();
});
