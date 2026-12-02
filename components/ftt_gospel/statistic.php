<?php
// СТАТИСТИКА БЛАГОВЕСТИЯ
function gospelStatFun($team, $teamsList, $html=true)
{
  $membersBlanksStatistic = GospelStatistic::membersBlanksStatistic();
  // список обучающиеся в команде
  $traineesList = GospelStatistic::traineesByTeam($team);
  // группы команды
  $groupsList = getGospelGroups($team);
  $groupsList_temp = [];
  foreach ($groupsList as $key_2 => $value_2) {
    $groupsList_temp[] = $value_2['gospel_group'];
  }

  // html
  $date_day = date('w');
  $remainder = $date_day - 2;
  $gospelTeamReportData = [];
  $date_current_report = date_create(date('Y-m-d'));

  // дней с начала семестра.
  $date1 = date('Y-m-d');
  $date2 = date_convert::ddmmyyyy_to_yyyymmdd(getValueFttParamByName('attendance_start'));
  $reportLength = DatesCompare::diff(date('Y-m-d'), date_convert::ddmmyyyy_to_yyyymmdd(getValueFttParamByName('attendance_start')));

  if ($remainder > 0) {
    // подготавлеваем даты периода
    $key_date = getDatePeriodText($remainder);
    // получаем данные по команде за период
    $gospelTeamReportData[$key_date] = GospelStatistic::teamReport($team, date('Y-m-d'), $remainder);
    // добавляем недостающие группы группу
    $tempCheck = addMissingGroups($groupsList_temp, $gospelTeamReportData[$key_date]);

    if (count((array)$tempCheck) > 0) {
      for ($ii=0; $ii < count((array)$tempCheck); $ii++) {
        $tempCheckIi = 0;
        if (isset($tempCheck[$ii])) {
          $tempCheckIi = $tempCheck[$ii];
        }

        $gospelTeamReportData[$key_date][] = array('id'=>0,'date'=>'−−.−−','gospel_team'=>$team, 'gospel_group'=>$tempCheckIi,'place'=>0, 'group_members'=>0,'number'=>0,'ftt_gospel'=>0, 'flyers'=>0,'people'=>0,'prayers'=>0,'baptism'=>0,'meets_last'=>0,'meets_current'=>0,'meetings_last'=>0, 'meetings_current'=>0,'first_contacts'=>0,'further_contacts'=>0,'homes'=>0,'comment'=>0);
      }
    }

    // Сортируем
    $nameSort  = array_column($gospelTeamReportData[$key_date], 'gospel_group');
    array_multisort($nameSort, SORT_ASC, $gospelTeamReportData[$key_date]);
    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("{$remainder} days"));
  } elseif ($remainder < 0) {
    $remainder = 7 + $remainder;
    // подготавлеваем даты периода
    $key_date = getDatePeriodText($remainder);
    // получаем данные по команде за период
    $gospelTeamReportData[$key_date] = GospelStatistic::teamReport($team, date('Y-m-d'), $remainder);
    // добавляем недостающие группы группу
    $tempCheck = addMissingGroups($groupsList_temp, $gospelTeamReportData[$key_date]);

    if (count((array)$tempCheck) > 0) {
      for ($ii=0; $ii < count((array)$tempCheck); $ii++) {
        $tempCheckIi = 0;
        if (isset($tempCheck[$ii])) {
          $tempCheckIi = $tempCheck[$ii];
        }
        $gospelTeamReportData[$key_date][] = array(
          'id'=>0,'date'=>'−−.−−','gospel_team'=>$team, 'gospel_group'=>$tempCheckIi,'place'=>0, 'group_members'=>0,'number'=>0,'ftt_gospel'=>0,'flyers'=>0,'people'=>0,'prayers'=>0,
          'baptism'=>0,'meets_last'=>0,'meets_current'=>0,'meetings_last'=>0, 'meetings_current'=>0,'first_contacts'=>0,'further_contacts'=>0,'homes'=>0,'comment'=>0);
      }
    }

    // Сортируем
    $nameSort  = array_column($gospelTeamReportData[$key_date], 'gospel_group');
    array_multisort($nameSort, SORT_ASC, $gospelTeamReportData[$key_date]);
    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("{$remainder} days"));
  }

  for ($i=0; $i < $reportLength; $i=$i+7) {
    // подготавлеваем даты периода
    $datePeriodWeek = date_create(date_format($date_current_report,"Y-m-d"));
    date_modify($datePeriodWeek,"-7 days");
    //date_sub($datePeriodWeek,date_interval_create_from_date_string("7 days"));
    $key_date = date_format($datePeriodWeek,"Y-m-d") . ' — ' . date_format($date_current_report,"Y-m-d");
    // получаем данные по команде за период
    $gospelTeamReportData[$key_date] = GospelStatistic::teamReport($team, date_format($date_current_report,"Y-m-d"));
    // добавляем недостающие группы группу
    $tempCheck = addMissingGroups($groupsList_temp, $gospelTeamReportData[$key_date]);
    if (count((array)$tempCheck) > 0) {
      for ($ii=0; $ii < count((array)$tempCheck); $ii++) {
        $tempCheckIi = 0;
        if (isset($tempCheck[$ii])) {
          $tempCheckIi = $tempCheck[$ii];
        }
        $gospelTeamReportData[$key_date][] = array(
          'id'=>0,'date'=>'−−.−−','gospel_team'=>$team, 'gospel_group'=>$tempCheckIi,'place'=>0, 'group_members'=>0,'number'=>0,'ftt_gospel'=>0,'flyers'=>0,'people'=>0,'prayers'=>0,
          'baptism'=>0,'meets_last'=>0,'meets_current'=>0,'meetings_last'=>0,'meetings_current'=>0,
          'first_contacts'=>0,'further_contacts'=>0,'homes'=>0,'comment'=>0);
      }
    }
    // Сортируем
    $nameSort  = array_column($gospelTeamReportData[$key_date], 'gospel_group');
    array_multisort($nameSort, SORT_ASC, $gospelTeamReportData[$key_date]);

    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("7 days"));
  }
  if ($html) {
    gospelStatGroupsHtml($membersBlanksStatistic, $teamsList, $gospelTeamReportData, $team);
  } else {
    $diagramsReportData = [];
    foreach ($gospelTeamReportData as $key => $value) {
      foreach ($value as $key_1 => $value_1) {

        $value_1['key_date'] = $key;
        if (isset($value_1['gospel_group'])) { // && isset($diagramsReportData[$value_1['gospel_group']])
          $diagramsReportDataGospelGroup = '';
          if (isset($value['gospel_group'])) {
            $diagramsReportDataGospelGroup = $value['gospel_group'];
          }
          $diagramsReportData[$diagramsReportDataGospelGroup][] = $value_1;
        } elseif(isset($value_1['gospel_group'])) {
          $diagramsReportData[$value['gospel_group']] = [];
          $diagramsReportData[$value['gospel_group']][] = $value_1;
        }
      }
    }

    foreach ($diagramsReportData as $key_3 => $value_3) {
      $nameSort = array_column($diagramsReportData[$key_3], 'gospel_group');
      array_multisort($nameSort, SORT_ASC, $diagramsReportData[$key_3]);
    }

    $diagramsReportDataStat = [];
    $prevKeyDate = '';
    foreach ($diagramsReportData as $key_4 => $value_4) {
      foreach ($value_4 as $key_5 => $value_5) {
        if ($value_5['gospel_group'] !== $prevKeyDate) {
          $prevKeyDate = $value_5['gospel_group'];
          if (!isset($diagramsReportDataStat[$value_5['gospel_group']])) {
            $diagramsReportDataStat[$value_5['gospel_group']] = [];
            $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']] = $value_5;
          } else {
            if (!isset($diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']])) {
              $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']] = $value_5;
            } else {
              $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['prayers'] += $value_5['prayers'];
              $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['flyers'] += $value_5['flyers'];
              $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['people'] += $value_5['people'];
            }
          }
        } else {
          if (!isset($diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']])) {
            $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']] = $value_5;
          } else {
            $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['prayers'] += $value_5['prayers'];
            $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['flyers'] += $value_5['flyers'];
            $diagramsReportDataStat[$value_5['gospel_group']][$value_5['key_date']]['people'] += $value_5['people'];
          }
        }
        $nameSort  = array_column($diagramsReportDataStat[$value_5['gospel_group']], 'key_date');
        array_multisort($nameSort, SORT_ASC, $diagramsReportDataStat[$value_5['gospel_group']]);
      }
    }

    gospelStatСolumn(array(), $teamsList, $diagramsReportDataStat, $team);
  }
}

function gospelStatGroupsHtml($membersBlanksStatistic, $teamsList, $gospelTeamReportData)
{
    $countForGTRDLoop = 0;
    foreach ($gospelTeamReportData as $key => $value) {
      $block = 0;

      if ($countForGTRDLoop == 0) {
        $teamsListGospelTeamZero = '';
        if (isset($value[0]['gospel_team'])) {
          $teamsListGospelTeamZero = $teamsList[$value[0]['gospel_team']];
        }
        echo "<div>"; //<h5>{$teamsListGospelTeamZero}</h5>
        $count = count((array)$gospelTeamReportData);
      }
      if (empty($value) && $countForGTRDLoop == 0) {
        $keyTemp = periodDateConvert($key);
        echo "<b>НЕДЕЛЯ {$count} {$keyTemp}</b><br>";
      } elseif(empty($value)) {
        $keyTemp = periodDateConvert($key);
        echo "<b style='display: inline-block; padding-top: 10px;'>НЕДЕЛЯ {$count} {$keyTemp}</b><br>";
      }
      foreach ($value as $key_1 => $value_1) {
        if (!$block) {
          if ($countForGTRDLoop != 0) {
            $keyTemp = periodDateConvert($key);
            echo "<b style='display: inline-block; padding-top: 10px;'>НЕДЕЛЯ {$count} {$keyTemp}</b><br>";
          } else {
            $keyTemp = periodDateConvert($key);
            echo "<b>НЕДЕЛЯ {$count} {$keyTemp}</b><br>";
          }
        }

        $value_1['meets_last'] += $value_1['meets_current'];
        $value_1['meetings_last'] += $value_1['meetings_current'];
        $dateEcho = '−−.−−';
        $colorRed = '';
        if ($value_1['date'] !== '−−.−−') {
          $dateEcho = date_convert::yyyymmdd_to_ddmm($value_1['date']);
        } else {
          $colorRed = 'color: red;';
        }
        $numberGospels = 0;
        $firstConact = 0;
        $furtherConact = 0;
        if (isset($membersBlanksStatistic[$value_1['id']])) {
          $numberGospels = $membersBlanksStatistic[$value_1['id']]['number'];
          $firstConact = $membersBlanksStatistic[$value_1['id']]['first_contacts'];
          $furtherConact = $membersBlanksStatistic[$value_1['id']]['further_contacts'];

        }

        echo "<span style='{$colorRed}'><b>Группа {$value_1['gospel_group']}</b><br>";
        echo $dateEcho . ' — Л'.$value_1['flyers'].', Б'.$value_1['people'] .', М'. $value_1['prayers'];
        echo ', Г' . $numberGospels .', Н' . $firstConact .', П' . $furtherConact;
        echo ', К' . $value_1['baptism'] .', В'. $value_1['meets_last'] .', С'. $value_1['meetings_last'] .', Д'. $value_1['homes'];
        echo '.</span><br>';

        $block = 1;
      }
      $count--;
      $countForGTRDLoop++;
    }
    if (count((array)$gospelTeamReportData) > 0) {
      echo "<hr></div>";
    }
}

// ГРАФИК СТОЛБИКИ СТАТИСТИКА БЛАГОВЕСТИЯ
function gospelStatСolumn($membersBlanksStatistic, $teamsList, $gospelTeamReportData, $team)
{
  $countForGTRDLoop = 0;
  echo "<h5 class='pt-3 cursor-pointer'>{$teamsList[$team]} +</h5>";
  echo "<div class='d-none'>";

  unset($gospelTeamReportData[0]);

  foreach ($gospelTeamReportData as $key => $value) {
    $block = 0;
    $prevGroup = '';
    $counter = 0;
    foreach ($value as $key_1 => $value_1) {

      if (!$value_1['gospel_group'] || $value_1['gospel_group'] == 0) {
        continue;
      }

      $totalGroupRender = totalGroupRender(totalGroupData(strval($value_1['gospel_team']), $value_1['gospel_group']));
      if ($counter === 0) {
        $prevGroup = $value_1['gospel_group'];
        echo "<div><b class='group_number' data-group='{$value_1['gospel_group']}'>Группа {$value_1['gospel_group']} {$totalGroupRender}</b><br></div>";
        echo "<div class='diagram_line'></div>";
        echo "<div class='d-flex overflow-auto mb-3'>";
      }

      if ($prevGroup !== $value_1['gospel_group']) {
        $prevGroup = $value_1['gospel_group'];

        if ($firstZero) {
          $firstZero = fasle;
        } else {
          echo "</div>";
        }

        echo "<div><b class='group_number' data-group='{$value_1['gospel_group']}'>Группа {$value_1['gospel_group']} {$totalGroupRender}</b><br></div>";
        echo "<div class='diagram_line'></div>";
        echo "<div class='d-flex overflow-auto mb-3'>";

      }
      if (!$block) {
        if ($countForGTRDLoop != 0) {

        } else {

        }
      }

      $value_1['meets_last'] += $value_1['meets_current'];
      $value_1['meetings_last'] += $value_1['meetings_current'];
      $dateEcho = '−−.−−';
      $colorRed = '';
      if ($value_1['date'] !== '−−.−−') {
        $dateEcho = date_convert::yyyymmdd_to_ddmm($value_1['date']);
      } else {
        $colorRed = 'color: red;';
      }
      $period_dates = periodDateConvert($value_1['key_date'], '-');
      echo "<div class='one_chart' style='{$colorRed} min-width: 100px;' data-period='{$period_dates}' data-flyers='{$value_1['flyers']}' data-group='{$value_1['gospel_group']}'>";
      $statColumn = ['Б'=>$value_1['people'], 'М'=>$value_1['prayers'], 'В'=>$value_1['meets_last']];
      $plot = new SimplePlot($statColumn, 100); //Создать диаграмму
      $plot->show(); //И показать её
      echo "<b style='padding-left: 7px;'>{$period_dates}</b></div>";
      $block = 1;
      $counter++;
    }
    echo "</div>";
    $countForGTRDLoop++;
  }

  echo "</div>";

}

function addMissingGroups($arr1, $arr2)
{
  $temp = [];
  $tempCheck = [];
  foreach ($arr2 as $key => $value) {
    $temp[$value['gospel_group']] = $value['gospel_group'];
  }
  $tempCheck = array_diff($arr1, $temp);

  return $tempCheck;
}

function addMissingTrainees($arr1, $arr2)
{
  $temp = [];

  foreach ($arr2 as $key => $value) {
    $temp[$value['member_key']] = $value['name'];
  }

  return array_diff($arr1, $temp);
}

function periodDateConvert($period, $separator=' — ')
{
  global $db;
  $period = db_real_escape_string($period);
  $separator = db_real_escape_string($separator);
  $keyTemp = explode(' — ', $period ?? '');
  $keyTemp = date_convert::yyyymmdd_to_ddmm($keyTemp[0]) . $separator . date_convert::yyyymmdd_to_ddmm($keyTemp[1]);

  return $keyTemp;
}

function getDatePeriodText($remainder=7)
{
  global $db;
  $remainder = db_real_escape_string($remainder);

  $datePeriodWeek = date_create(date('Y-m-d'));
  date_sub($datePeriodWeek,date_interval_create_from_date_string("{$remainder} days"));
  return date_format($datePeriodWeek,"Y-m-d") . ' — ' . date('Y-m-d');
}

function addTraineeAndSort(&$arr, $keyArr, $check)
{
  if (count((array)$check) > 0) {
    // добавляем
    foreach ($check as $key => $value) {
      $arr[$keyArr][] = array(
        'id'=>0,'date'=>'−−.−−', 'member_key'=>$key,
        'name'=>$value,'first_contacts'=>0,'further_contacts'=>0,'number'=>0);
    }
    // Сортируем
    array_multisort(array_column($arr[$keyArr], 'name'), SORT_ASC, $arr[$keyArr]);
  }
}

// === ИТОГИ === //
function totalGroupRender($data)
{
  $ftt_gospel=0;
  $flyers=0;
  $people=0;
  $prayers=0;
  $baptism=0;
  $meets_last=0;
  $meets_current=0;
  $meetings_last=0;
  $meetings_current=0;
  $first_contacts=0;
  $further_contacts=0;
  $homes=0;
  foreach ($data as $value) {
    $ftt_gospel+=$value['ftt_gospel'] ?? 0;
    $flyers+=$value['flyers'] ?? 0;
    $people+=$value['people'] ?? 0;
    $prayers+=$value['prayers'] ?? 0;
    $baptism+=$value['baptism'] ?? 0;
    $meets_last+=$value['meets_last'] ?? 0;
    $meets_current+=$value['meets_current'] ?? 0;
    $meetings_last+=$value['meetings_last'] ?? 0;
    $meetings_current+=$value['meetings_current'] ?? 0;
    $first_contacts+=$value['first_contacts'] ?? 0;
    $further_contacts+=$value['further_contacts'] ?? 0;
    $homes+=$value['homes'] ?? 0;
  }
  return "Л{$flyers}, Б{$people}, М{$prayers}";
}

// === СТАТИСТИКА ПО ГРУППАМ === //


// === СТАТИСТИКА ПО ОБУЧАЮЩИМСЯ === //
function gospelStatFunPersonal($team,$teamName)
{
  echo "<div><h5>{$teamName[$team]}</h5></div>";
  // обучающиеся

  // periods
  $date_day = date('w');
  $remainder = $date_day - 2;
  $gospelTeamReportData = [];
  $date_current_report = date_create(date('Y-m-d'));

  // дней с начала семестра.
  $date1 = date('Y-m-d');
  $date2 = date_convert::ddmmyyyy_to_yyyymmdd(getValueFttParamByName('attendance_start'));
  $reportLength = DatesCompare::diff(date('Y-m-d'), date_convert::ddmmyyyy_to_yyyymmdd(getValueFttParamByName('attendance_start')));

  // обучающиеся служащего
  $trainee_list_team = GospelStatistic::traineesByTeamWithName($team);

  // ЗДЕСЬ НУЖНО ДОБАВИТЬ ПЕРИОДЫ В ВЫЧИТАНИЕМ Х ДНЕЙ, А НИЖЕ 7 ДНЕЙ
  if ($remainder > 0) {
    // подготавливаем даты периода
    $key_date = getDatePeriodText($remainder);
    // получаем данные по команде за период
    $gospelTextData[$key_date] = statistics::gospelPersonalSeven($trainee_list_team,  $remainder);
    // добавляем недостающихся обучающихся и сортируем
    addTraineeAndSort($gospelTextData, $key_date, addMissingTrainees($trainee_list_team, $gospelTextData[$key_date]));
    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("{$remainder} days"));
  } elseif ($remainder < 0) {
    $remainder = 7 + $remainder;
    // подготавлеваем даты периода
    $key_date = getDatePeriodText($remainder);
    // получаем данные по команде за период
    $gospelTextData[$key_date] = statistics::gospelPersonalSeven($team, $remainder);
    // добавляем недостающихся обучающихся и сортируем
    addTraineeAndSort($gospelTextData, $key_date, addMissingTrainees($trainee_list_team, $gospelTextData[$key_date]));
    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("{$remainder} days"));
  }

  // ЗДЕСЬ С ВЫЧИТАНИЕМ 7 ДНЕЙ
  for ($i=0; $i < $reportLength; $i=$i+7) {

    // подготавлеваем даты периода
    $datePeriodWeek = date_create(date_format($date_current_report,"Y-m-d"));
    date_modify($datePeriodWeek,"-7 days");

    //date_sub($datePeriodWeek,date_interval_create_from_date_string("7 days"));
    $key_date = date_format($datePeriodWeek,"Y-m-d") . ' — ' . date_format($date_current_report,"Y-m-d");

    // получаем данные по команде за период
    $gospelTextData[$key_date] = GospelStatistic::personalReport($trainee_list_team, 7,  date_format($date_current_report,"Y-m-d"));

    // добавляем недостающихся обучающихся и сортируем
    addTraineeAndSort($gospelTextData, $key_date, addMissingTrainees($trainee_list_team, $gospelTextData[$key_date]));

    // задаём дату для следующей итерации
    date_sub($date_current_report,date_interval_create_from_date_string("7 days"));
  }

  if (count((array)$gospelTextData) > 0 || count((array)$trainee_list_team) > 0) {

    $statisticPersonal = [];
    // обучающиеся data
    foreach ($gospelTextData as $key_2 => $value_2) {
      foreach ($value_2 as $key_3 => $value_3) {
        if (!isset($value_3[$key_2])) {
            $value_3[$key_2] = [];
        }
        if (!isset($statisticPersonal[$key_2][$value_3['member_key']])) {
          $statisticPersonal[$key_2][$value_3['member_key']] = array($value_3['number'], $value_3['first_contacts'], $value_3['further_contacts']);
        } else {
          $statisticPersonal[$key_2][$value_3['member_key']][0] += $value_3['number'];
          $statisticPersonal[$key_2][$value_3['member_key']][1] += $value_3['first_contacts'];
          $statisticPersonal[$key_2][$value_3['member_key']][2] += $value_3['further_contacts'];
        }
      }
    }

    // обучающиеся html
    $gospelText = '';
    $counterPeriods = 0;
    foreach ($statisticPersonal as $key_2 => $value_2) {
      if ($counterPeriods > 0) {
        $gospelText .= '<br>';
      }
      $gospelText .= "<b>Период {$key_2}</b><br>";
      foreach ($value_2 as $key_3 => $value_3) {
        $colorRed = '';
        if (!$value_3[0] && !$value_3[1] && !$value_3[2]) {
          $colorRed = 'color: red;';
        }
        $gospelText .= "<span style='{$colorRed}'>" . short_name::no_middle($trainee_list_team[$key_3]) . ": В" . $value_3[0] . ', Н'. $value_3[1]. ', П'. $value_3[2];
        $gospelText .= "</span><br>";
      }
      $counterPeriods++;
    }
    $gospelText .= '<hr>';
  }
  echo $gospelText;
}
