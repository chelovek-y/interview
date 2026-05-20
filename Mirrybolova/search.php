<?php


defined('_JEXEC') or die('Restricted access');
require_once JPATH_SITE.'/components/com_content/helpers.php';
require_once JPATH_SITE.'/components/com_ncatalogues/helpers/ncatalogues.php';
jimport('joomla.application.component.controller');

class ncataloguesControllerSearch extends JControllerLegacy
{

	public function search_results()
	{

		$text = $_REQUEST['value'];
		if (mb_strlen($text)<3) {return false;}

		require_once JPATH_SITE.'/components/com_content/helpers/route.php';
		$db = &JFactory::getDBO();


		$cacheDay = ncataloguesHelper::getOption("search_cache_done_day");

		$text = $this->formatText($text);

		$sql = $this->generQuery($text, $cacheDay);
		$sql = $db->escape($sql);
		$db->setQuery($sql);
		$row = $db->loadObject();


		//print_r($row); print_r('<br/>');   exit();

		$results = $this->rowToResults($row);


		if (!$results) {
			//запрос для слов с ошибками
			$sql = $this->generQuery2($text, $cacheDay);
			// print_r($sql); print_r('<br/>');
			$db->setQuery($sql);
			$row = $db->loadObject();
			$results = $this->rowToResults($row);
		}

		if (!$results) {exit();}


		foreach($results as $i=>$r){

			$title = $r['title'];
			$link = $r['link'];
			$imgUrl = $r['imgUrl'];
			$year = $r['year'];




			?>

			<div class="search-results" onclick="location.href='<?php echo $link ?>'"><div class="search-results-row">
			<div class="search-results-image"><a href="<?php echo $link ?>"><img itemprop="image" src="<?php echo  $imgUrl ?>" /></a></div>

			<div class="search-results-title"><a href="<?php echo $link ?>"><?php echo $title ?></a>
			<div class="search-results-year"><?php echo $year; ?></div>
			</div>
			</div></div>

			<?php
		}
		//  endTime() ;
		exit();



	}

	private function rowToResults($row)
	{

		$results=array();

		for($i=1; $i<=10; $i++){

		$contentIdT="contentId$i";
		$contentId = $row->$contentIdT;
		if (!$contentId) {break;}

		$titleT="title$i";
		$linkT="link$i";
		$imgUrlT="imgUrl$i";
		$yearT="year$i";

		$title = $row->$titleT;
		$link = $row->$linkT;
		$imgUrl = $row->$imgUrlT;
		$year = $row->$yearT;

		$results[$i]=array(
		'title'=>$title,
		'link'=>$link,
		'imgUrl'=>$imgUrl,
		'year'=>$year,
		) ;
		}

		return $results;

	}


	private function generQuery($text, $cacheDay)
	{

		$limitLetters = 25;
		$text = trim($text);
		$numLetters = mb_strlen($text);

		if ( $numLetters > $limitLetters) {
			$type="long";
		} else{
			$type="normal" ;
		}



		$sql = "SELECT * FROM #__search_cash ";
		$sql.= "WHERE createDay = '$cacheDay' AND ";

		if ($type=='normal') {
			$sql.= "numLetters = '$numLetters' AND ";
			$sql.= "text = '$text' ";
		}else{
			$sql.= "text LIKE '$text%' ";
		}

		return $sql;


	}


	private function generQuery2($text, $cacheDay)
	{

		$text = trim($text);
		if (!$text) {return false;}

		$wordsAr = explode(" ", $text);
		$numWords = count($wordsAr);

		$endWord =$wordsAr[($numWords-1)] ;
		$endWordLetters = mb_strlen($endWord);

		if ($endWordLetters<=3) {array_splice($wordsAr,  -1); }
		$numWords = count($wordsAr);
		$text= implode(" ", $wordsAr);
		if (!$text) {return false;}

		$codePhrase = $this->dmstring($text);
		//$codesAr = $this->dmstring2($text);
		//if ($codesAr) {$codePhrase = implode(' ', $codesAr);}

		if (!$codePhrase) {return false;}


		$sql.= "SELECT * FROM #__search_cash ";
		$sql.= "WHERE createDay = '$cacheDay' AND ";
		$sql.= "fullWords = '1' AND ";
		$sql.= "numWords = '$numWords' AND ";
		$sql.= "code = '$codePhrase'  ";

		return $sql;

	}




	private function formatText($text)
	{

		//S.W.A.T
		$pattern = '/([a-zA-Z]{1})(\.)([a-zA-Z]{1})/';
		$replacement = '$1$3';
		$text = preg_replace($pattern, $replacement, $text);
		$text = preg_replace($pattern, $replacement, $text);


		$text = strtolower($text);

		//удаляем из конца
		$symbols = array("!", "?", ":", ",", ". ", "+", "-", "=", "%", "\"",  ">", "<");
		$endLet = mb_substr($text,-1);
		if (in_array($endLet,$symbols)) {
		$text = mb_substr($text,0,-1);
		}

		//заменяем на пробелы внутри текста
		$symbols = array("!", "?", ":", ",", ". ", "+", "-", "=", "%", "\"",  ">", "<");
		$text = str_replace($symbols, " ", $text);

		//очищаем слова по сторонам - конец и начало
		$symbols2 = array("’", "'");
		$text = $this->cleanSidesWords($text, $symbols2);


		$text = str_replace("&", " and ", $text);
		$text = str_replace("’", "'", $text);

		$text = str_replace("  ", " ", $text);
		$text = str_replace("  ", " ", $text);

		$text = ltrim($text);

		return $text;

	}




	private function cleanSidesWords($text, $symbols, $side = "both")
	{

		if (!$text) {
			return $text;
		}

		$wordsArr = explode(" ", $text);
		$cleanedWords = [];

		foreach ($wordsArr as $word) {
			// Защита от двойных пробелов
			if ($word === "") { continue;}

			$len = mb_strlen($word);

			if ($len <= 2) {

				$word = str_replace($symbols, "", $word);

			} else {

				$firstSym = mb_substr($word, 0, 1);
				$lastSym  = mb_substr($word, -1);

				$trimLeft  = ($side === "both" || $side === "left")  && in_array($firstSym, $symbols);
				$trimRight = ($side === "both" || $side === "right") && in_array($lastSym, $symbols);

				if ($trimLeft && $trimRight) {
					$word = mb_substr($word, 1, -1);
				} elseif ($trimLeft) {
					$word = mb_substr($word, 1);
				} elseif ($trimRight) {
					$word = mb_substr($word, 0, -1);
				}

			}

			if ($word !== "") { $cleanedWords[] = $word;}

	}

		return implode(" ", $cleanedWords);
	}


	private function dmword($string, $is_cyrillic = true)
	{
		static $codes = array(
		'A' =>    array(array(0, -1, -1),
		'I' =>    array(array(0, 1, -1)),
		'J' =>    array(array(0, 1, -1)),
		'Y' =>    array(array(0, 1, -1)),
		'U' =>    array(array(0, 7, -1))),

		'B' =>    array(array(7, 7, 7)),

		'C' =>    array(array(5, 5, 5), array(4, 4, 4),
		'Z' =>     array(array(4, 4, 4),
		'S' =>    array(array(4, 4, 4))),
		'S' =>    array(array(4, 4, 4),
		'Z' =>    array(array(4, 4, 4))),
		'K' =>    array(array(5, 5, 5), array(45, 45, 45)),
		'H' =>    array(array(5, 5, 5), array(4, 4, 4),
		'S' =>    array(array(5, 54, 54)))),

		'D' =>    array(array(3, 3, 3),
		'T' =>    array(array(3, 3, 3)),
		'Z' =>    array(array(4, 4, 4),
		'H' =>    array(array(4, 4, 4)),
		'S' =>    array(array(4, 4, 4))),
		'S' =>    array(array(4, 4, 4),
		'H' =>    array(array(4, 4, 4)),
		'Z' =>    array(array(4, 4, 4))),
		'R' =>    array(
		'S' =>    array(array(4, 4, 4)),
		'Z' =>    array(array(4, 4, 4)))),

		'E' =>    array(array(0, -1, -1),
		'I' =>    array(array(0, 1, -1)),
		'J' =>    array(array(0, 1, -1)),
		'Y' =>    array(array(0, 1, -1)),
		'U' =>    array(array(1, 1, -1))),

		'F' =>    array(array(7, 7, 7),
		'B' =>    array(array(7, 7, 7))),

		'G' =>    array(array(5, 5, 5)),

		'H' =>    array(array(5, 5, -1)),

		'I' =>    array(array(0, -1, -1),
		'A' =>    array(array(1, -1, -1)),
		'E' =>    array(array(1, -1, -1)),
		'O' =>    array(array(1, -1, -1)),
		'U' =>    array(array(1, -1, -1))),

		'J'    =>    array(array(4, 4, 4)),

		'K' =>    array(array(5, 5, 5),
		'H' =>    array(array(5, 5, 5)),
		'S' =>    array(array(5, 54, 54))),

		'L' =>    array(array(8, 8, 8)),

		'M' =>    array(array(6, 6, 6),
		'N' =>    array(array(66, 66, 66))),

		'N' =>    array(array(6, 6, 6),
		'M' =>    array(array(66, 66, 66))),

		'O' =>    array(array(0, -1, -1),
		'I' =>    array(array(0, 1, -1)),
		'J' =>    array(array(0, 1, -1)),
		'Y' =>    array(array(0, 1, -1))),

		'P' =>    array(array(7, 7, 7),
		'F'    =>    array(array(7, 7, 7)),
		'H'    =>    array(array(7, 7, 7))),

		'Q' =>    array(array(5, 5, 5)),

		'R' =>    array(array(9, 9, 9),
		'Z'    =>    array(array(94, 94, 94), array(94, 94, 94)), // special case
		'S' =>    array(array(94, 94, 94), array(94, 94, 94))), // special case

		'S' =>    array(array(4, 4, 4),
		'Z' =>    array(array(4, 4, 4),
		'T' =>    array(array(2, 43, 43)),
		'C' =>    array(
		'Z' => array(array(2, 4, 4)),
		'S' => array(array(2, 4, 4))),
		'D' =>    array(array(2, 43, 43))),
		'D' =>    array(array(2, 43, 43)),
		'T' =>    array(array(2, 43, 43),
		'R'    =>    array(
		'Z' =>    array(array(2, 4, 4)),
		'S' =>    array(array(2, 4, 4))),
		'C' =>    array(
		'H' =>    array(array(2, 4, 4))),
		'S' =>    array(
		'H'    =>    array(array(2, 4, 4)),
		'C' =>    array(
		'H' =>    array(array(2, 4, 4))))),
		'C'    =>    array(array(2, 4, 4),
		'H' =>    array(array(4, 4, 4),
		'T' => array(array(2, 43, 43),
		'S' => array(
		'C' => array(
		'H' =>    array(array(2, 4, 4))),
		'H' => array(array(2, 4, 4))),
		'C' => array(
		'H' =>    array(array(2, 4, 4)))),
		'D' =>    array(array(2, 43, 43)))),
		'H' =>    array(array(4, 4, 4),
		'T'    =>    array(array(2, 43, 43),
		'C' =>    array(
		'H' =>    array(array(2, 4, 4))),
		'S' =>    array(
		'H' =>    array(array(2, 4, 4)))),
		'C'    =>    array(
		'H' =>    array(array(2, 4, 4))),
		'D' =>    array(array(2, 43, 43)))),

		'T' =>    array(array(3, 3, 3),
		'C' =>    array(array(4, 4, 4),
		'H' =>    array(array(4, 4, 4))),
		'Z'    =>    array(array(4, 4, 4),
		'S' =>    array(array(4, 4, 4))),
		'S' =>    array(array(4, 4, 4),
		'Z' =>    array(array(4, 4, 4)),
		'H' =>    array(array(4, 4, 4)),
		'C' =>    array(
		'H' =>    array(array(4, 4, 4)))),
		'T' =>    array(
		'S' =>    array(array(4, 4, 4),
		'Z' =>    array(array(4, 4, 4)),
		'C' =>    array(
		'H' =>    array(array(4, 4, 4)))),
		'C' =>    array(
		'H' =>    array(array(4, 4, 4))),
		'Z' =>    array(array(4, 4, 4))),
		'H' =>    array(array(3, 3, 3)),
		'R' =>    array(
		'Z' =>    array(array(4, 4, 4)),
		'S' =>    array(array(4, 4, 4)))),

		'U' =>    array(array(0, -1, -1),
		'E' =>    array(array(0, -1, -1)),
		'I' =>    array(array(0, 1, -1)),
		'J' =>    array(array(0, 1, -1)),
		'Y' =>    array(array(0, 1, -1))),

		'V' =>    array(array(7, 7, 7)),

		'W' =>    array(array(7, 7, 7)),

		'X' =>    array(array(5, 54, 54)),

		'Y' =>    array(array(1, -1, -1)),

		'Z' =>    array(array(4, 4, 4),
		'D' =>    array(array(2, 43, 43),
		'Z' =>    array(array(2, 4, 4),
		'H' =>    array(array(2, 4, 4)))),
		'H' =>    array(array(4, 4, 4),
		'D' => array(array(2, 43, 43),
		'Z' =>    array(
		'H' =>    array(array(2, 4, 4))))),
		'S' =>    array(array(4, 4, 4),
		'H' =>    array(array(4, 4, 4)),
		'C' =>    array(
		'H' =>    array(array(4, 4, 4))))));

		$length = strlen($string);
		$output = '';
		$i = 0;

		$previous = -1;

		while ($i < $length)
		{
			$current = $last = &$codes[$string[$i]];

			for ($j = $k = 1; $k < 7; $k++)
			{
			if (!isset($string[$i + $k]) ||
			!isset($current[$string[$i + $k]]))
			break;

			$current = &$current[$string[$i + $k]];

			if (isset($current[0]))
			{
			$last = &$current;
			$j = $k + 1;
			}
			}

			if ($i == 0)
				$code = $last[0][0];
			elseif (!isset($string[$i + $j]) || ($codes[$string[$i + $j]][0][0] != 0))
				$code = $is_cyrillic ? (isset($last[1]) ? $last[1][2] : $last[0][2]) : $last[0][2];
			else
				$code = $is_cyrillic ? (isset($last[1]) ? $last[1][1] : $last[0][1]) : $last[0][1];

			if (($code != -1) && ($code != $previous))

				$output .= $code;

				$previous = $code;

				$i += $j;

		}

		return str_pad(substr($output, 0, 6), 6, '0');
	}


	private function dmstring($string)
	{

		$string = strtoupper($string);
		$words = explode(' ', $string);

		foreach($words as  $word){
			$code = $this->dmword($word,false);
			$codes[] = $code;
		}
		$string2 = implode(' ', $codes);

		return $string2;
	}


}


?>