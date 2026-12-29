<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace filter_wikipediacalls;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Implementation of the Moodle filter API for the Wikipediacalls filter.
 * @package    filter_wikipediacalls
 * @copyright  2006 Valery Fremaux (valery.fremaux@gmail.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text_filter extends \core_filters\text_filter {

    /**
     * Filter.
     * @param string $text
     * @param array $options
     * @return mixed
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function filter($text, array $options = []) {
        global $USER, $CFG, $PAGE, $COURSE;
        global $wikiBlockCount;
        static $needcss = true;

        $PAGE->requires->js('/filter/wikipediacalls/js/module.js');

        $config = get_config('filter_wikipediacalls');

        // Setting hardware default if never set before.
        if (!isset($config->baseurl)) {
            set_config('baseurl', "http://<%%LANG%%>.wikipedia.org/wiki/", 'filter_wikipediacalls');
        }

        // Filters special tags inserts :
        // Get word before [WP] marker,
        // replace word and marker by wikipedia link (language aware).
        $lang = substr($USER->lang ?? '', 0, 2);
        if ($lang == '') {
            $lang = "fr";
        }

        $defaultwikibase = str_replace('<%%LANG%%>', $lang, $config->baseurl);

        // This collects all wikipedia keys for reporting.
        if ($PAGE->user_is_editing() && $config->showkeys) {

             $wpkeys = [];
              preg_match_all("/(\\w+)\\[WP\\]/", $text, $matches, PREG_PATTERN_ORDER);

            foreach ($matches[1] as $amatch) {
                  $wpkeys[urlencode($amatch)] = $defaultwikibase.urlencode($amatch);
            }

             preg_match_all("/(\\w+)\\[WP\\|([^\\|]*)\\|([^\\]]+)\\]/", $text, $matches, PREG_PATTERN_ORDER);
            $matchcount = count($matches[1]);
            for ($i = 0; $i < $matchcount; $i++) {
                $wikibase = str_replace("<%%LANG%%>", $matches[3][$i], $config->baseurl);
                if (!empty($matches[2][$i])) {
                      $wpkeys[urlencode($matches[2][$i])] = $wikibase.str_replace('+', '_', urlencode($matches[2][$i]));
                } else {
                     $wpkeys[urlencode($matches[1][$i])] = $wikibase.str_replace('+', '_', urlencode($matches[1][$i]));
                }
            }

              preg_match_all("/(\\w+)\\[WP\\|([^|\\]]+)\\]/", $text, $matches, PREG_PATTERN_ORDER);

            foreach ($matches[2] as $amatch) {
                  $wpkeys[urlencode($amatch)] = $defaultwikibase.str_replace('+', '_', urlencode($amatch));
            }
        }

        // This inserts any wikipedia calls.
        $text = preg_replace("/(\\w+)\\[WP\\]/", "<a href=\"{$defaultwikibase}\\1\" target=\"_blank\">\\1</a>", $text);
        $link = "<a href=\"".str_replace("<%%LANG%%>", "\\3", $config->baseurl)."\\2\" target=\"_blank\">\\1</a>";
        $text = preg_replace("/(\\w+)\\[WP\\|([^\\|\\]]+)\\|([^|\\]]+)\\]/", $link, $text);
        $link = "<a href=\"".str_replace("<%%LANG%%>", "\\2", $config->baseurl)."\\1\" target=\"_blank\">\\1</a>";
        $text = preg_replace("/(\\w+)\\[WP\\|\\|([^|\\]]+)\\]/", $link, $text);
        $text = preg_replace("/(\\w+)\\[WP\\|([^\\]]+)\\]/", "<a href=\"{$defaultwikibase}\\2\" target=\"_blank\">\\1</a>", $text);
        $text = preg_replace("/\\[WP\\]/", '', $text);

        // This prepare wikipedia reports and testing invocator.
        if ($PAGE->user_is_editing() && $config->showkeys) {
            if (count($wpkeys)) {
                if ($needcss) {
                    $cssurl = "{$CFG->wwwroot}/filter/wikipedialinks/styles.css";
                    $text = "<link rel=\"stylesheet\" type=\"text/css\" src=\"{$cssurl}\" />\n".$text;
                }

                $keysstr = get_string('wikipediakeys', 'filter_wikipediacalls');
                $text = $text.'<div class="wikipediacalls-report"><br/>'.$keysstr.' : <br>'.implode('<br>', $wpkeys);

                // Pass all keys and call data to session for checking.
                if (!isset($wikiBlockCount)) {
                    $wikiBlockCount = 0;
                }
                $_SESSION['wikipediakeys'][$wikiBlockCount] = $wpkeys;

                // If link code is not loaded, load link code.
                $wikipediacallslinklabelstr = get_string('wikipediacallslinklabel', 'filter_wikipediacalls');
                // REM : no include can be used here as effective code production is delayed.
                $jscall = "Javascript:wf_openCallCheckWindow('{$wikiBlockCount}', '{$COURSE->id}', '{$CFG->wwwroot}')";
                $testcallslink = "<p><a href=\"$jscall\">$wikipediacallslinklabelstr</a></p>";
                $text = $text.$testcallslink.'</div>';
                $wikiBlockCount++;
            }
        }

        // Special views for developper.

        return $text;  // Look for all these words in the text.
    }
}
