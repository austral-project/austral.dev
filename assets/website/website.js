/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import "./website.scss";
import design from "../design/design.js";
import code from "../documentation/code/code.js";
import compare from "./compare/compare.js";
import faq from "./faq/faq.js";
import header from "./header/header.js";
import motion from "./motion/motion.js";

// Scripts of austral.dev, loaded with "defer". Everything can be read without them.
const showSections = header();
design(() => {
  code();
  compare();
  faq();
  const stops = [showSections(), motion()];

  return () => stops.forEach((stop) => stop());
});
