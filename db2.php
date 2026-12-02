<?php
// START get admins by L R C key
// Для получения всех местностей использовать существующий код используемый для комбобокса
function db_getAdminLocalitiesOnly ($adminId) {
    $adminId = db_real_escape_string($adminId);

    $res=db_query ("SELECT DISTINCT * FROM (
                    SELECT l.key as id, l.name as name
                    FROM access a
                    LEFT JOIN country c ON c.key = a.country_key
                    LEFT JOIN region r ON r.key = a.region_key or c.key=r.country_key
                    INNER JOIN locality l ON l.region_key = r.key OR l.key=a.locality_key
                    LEFT JOIN member m ON m.locality_key = l.key
                    WHERE a.member_key='$adminId'
                    UNION
                    SELECT l.key as id, l.name as name
                    FROM member m
                    LEFT JOIN locality l ON l.key=m.locality_key
                    WHERE m.admin_key='$adminId'
                    UNION
                    SELECT l.key as id, l.name as name
                    FROM reg
                    INNER JOIN member m ON m.key=reg.member_key
                    LEFT JOIN locality l ON l.key=m.locality_key
                    WHERE reg.admin_key='$adminId'
                    ) q ORDER BY q.name");

    $localities = array ();
    while ($row = $res->fetch_assoc()) $localities[]=$row['id'];
    return $localities;
}

// get admins by region key
function db_getAdminRegionOnly($adminId) {
    $adminId = db_real_escape_string($adminId);

    $res=db_query ("SELECT region_key as region
                    FROM access
                    WHERE member_key = '$adminId' AND region_key IS NOT NULL");
    $regions = array ();
    while ($row = $res->fetch_assoc()) $regions[]=$row['region'];
    return $regions;
}

function db_getAdminCountryOnly($adminId) {
    $adminId = db_real_escape_string($adminId);

    $res=db_query ("SELECT country_key as country
                    FROM access
                    WHERE member_key = '$adminId' AND country_key IS NOT NULL");
    $countries = array ();
    while ($row = $res->fetch_assoc()) $countries[]=$row['country'];
    return $countries;
}

function db_getAdminsByRegion ($regions) {
    $regions = implode( "','", $regions ?? []);
    //$regions = db_real_escape_string($regions);
    $res=db_query ("SELECT member_key as id, region_key as region FROM access
    WHERE region_key IN ('".$regions."') ORDER BY region");

    $admins = array ();
    while ($row = $res->fetch_assoc()) $admins[]=$row['id'];
    return ($admins) ? $admins : null;
}
// get admins by country key
function db_getAdminsByCountry ($regions) {

    $regions = implode( "','", $regions ?? []);
    //$regions = db_real_escape_string($regions);
    $res=db_query ("SELECT member_key as id, country_key as country FROM access
    WHERE country_key IN ('".$regions."') ORDER BY country");

    $admins = array ();
    while ($row = $res->fetch_assoc()) $admins[]=$row['id'];
    return ($admins) ? $admins : null;
}
// get admins by locality key
function db_getAdminsByLocalitiesNew ($regions) {
    $regions = implode( "','", $regions ?? []);
    //$regions = db_real_escape_string($regions);
    $res=db_query ("SELECT member_key as id, locality_key as locality FROM access
    WHERE locality_key IN ('".$regions."') ORDER BY locality");

    $admins = array ();
    while ($row = $res->fetch_assoc()) $admins[]=$row['id'];
    return ($admins) ? $admins : null;
}

function db_getAdminsByLRC($memberId) {
  $countriesArr = db_getAdminCountryOnly($memberId);
  $regionsArr = db_getAdminRegionOnly($memberId);
  $localitiesArr = db_getAdminLocalitiesOnly($memberId);
  $arrResult = array ();
  if ($localitiesArr) {
    $a = db_getAdminsByLocalitiesNew($localitiesArr);
    if (is_array($a)) {
      $arrResult = array_merge($arrResult, $a);
    }
  };
  if ($regionsArr) {
    $b = db_getAdminsByRegion($regionsArr);
    if (is_array($b)) {
      $arrResult = array_merge($arrResult, $b);
    }
  };
  if ($countriesArr) {
    $c = db_getAdminsByCountry($countriesArr);
    if (is_array($c)) {
      $arrResult = array_merge($arrResult, $c);
    }
  };
  $arrResult = array_keys(array_flip($arrResult));
  return $arrResult;
};

// get admins name by member key
function db_getAdminsNameByMembersKeys ($memberKeys) {
    $memberKeys = implode( "','", $memberKeys ?? []);
    $res=db_query ("SELECT m.key as id, m.name as name FROM member m
    WHERE m.key IN ('".$memberKeys."') ORDER BY id");

    $admins = array ();
    while ($row = $res->fetch_assoc()) $admins[$row['id']]=$row['name'];
    return $admins;
}

// STOP get admins by L R C key
// START access to Archive for admins
function  db_isAuthorEvents($memberId) {
    $memberId = db_real_escape_string($memberId);

    $res = db_query("SELECT `key` FROM event WHERE `author`='$memberId'");

    if($res->num_rows > 0){
        $row= $res->fetch_object();
            return true;
    }
    return false;
}

function  db_isAuthorArciveEvents($memberId) {
    $memberId = db_real_escape_string($memberId);

    $res = db_query("SELECT `id` FROM event_archive WHERE `author`='$memberId'");

    if($res->num_rows > 0){
        $row= $res->fetch_object();
            return true;
    }
    return false;
}

function  db_isAdminArciveEvents($memberId) {
    $memberId = db_real_escape_string($memberId);

    $res = db_query("SELECT `id` FROM event_archive_access WHERE `member_key`='$memberId'");

    if($res->num_rows > 0){
        $row= $res->fetch_object();
            return true;
    }
    return false;
}
// STOP access to Archive for admins

function db_getMsgParamPrivate() {
  $msg = 'msg_private_event';

  $res=db_query ("SELECT `value` FROM param WHERE `name` = '$msg'");
  $msgEcho = '';
  while ($row = $res->fetch_assoc()) $msgEcho=$row['value'];
  return $msgEcho;
}

// servisone This use in Contacts, Practices & formtab
function db_getServiceonesPvom() {
  $memberId = db_getMemberIdBySessionId (session_id());
  $localities = db_getAdminMeetingLocalities($memberId);

  $sqlLoc = '';
  if (!$localities) {
    return [];
  }
  foreach ($localities as $key4 => $value4) {
    if ($sqlLoc) {
      $sqlLoc = $sqlLoc." OR locality_key = '$key4'";
    } else {
      $sqlLoc = " locality_key = '$key4'";
    }

  }
// Здесь лучше отсортировать участников из нужных зон, доступных администратору
  $res = db_query("SELECT `serving` FROM member WHERE ($sqlLoc) AND `serving` <> '' ");

  $types = array ();
  while ($row = $res->fetch_assoc()) $types[]=$row['serving'];

//compare admins localities NEED
/*
  foreach ($types as $key=>$value){
    $b = db_getAdminMeetingLocalities($types[$key]);
    $a='';
    foreach ($b as $key3=>$value3){
      $a = in_array($b[$key3], $localities);
      if ($a) {
        break;
      }
    }
    if (!$a) {
      unset($types[$key]);
    }
  }
*/

  $admins = array ();

  foreach ($types as $value0){
    $res0 = db_query("SELECT `key`, `name` FROM member WHERE `key` = '$value0'");

    while ($row0 = $res0->fetch_assoc()) $admins[$row0['key']]=$row0['name'];
  }

return $admins;

}

function db_getResponsiblesLocality() {
  $memberId = db_getMemberIdBySessionId (session_id());
  $localities = db_getAdminMeetingLocalities($memberId);
  $whereClause = '';

  if (!$localities) {
    return [];
  }
  foreach ($localities as $key4 => $value4) {
    if ($whereClause) {
      $whereClause = $whereClause." OR locality_key = '$key4'";
    } else {
      $whereClause = " locality_key = '$key4'";
    }
  }
  // соединить таблицу с МЕМБЕР что бы сразу получить ФИО ответственных
// Здесь лучше отсортировать участников из нужных зон, доступных администратору
  $res = db_query("SELECT `member_key` FROM access WHERE ($whereClause)");

  $types = array ();
  while ($row = $res->fetch_assoc()) $types[]=$row['member_key'];

  $admins = array ();
  $unicTypes = array_unique($types);
  foreach ($unicTypes as $value0){
    $res0 = db_query("SELECT `key`, `name` FROM member WHERE `key` = '$value0'");

    while ($row0 = $res0->fetch_assoc()) $admins[$row0['key']]=$row0['name'];
  }

  return $admins;

}
function getValueParamByName($name) {
    $name = db_real_escape_string($name);
    $result = '';
    $res = db_query("SELECT `value` FROM param WHERE `name` = '$name'");
    while ($row = $res->fetch_assoc()) $result=$row['value'];

    return $result;
}
// check of a notice
function db_checkNotice ($adminId) {
    $adminId = db_real_escape_string($adminId);
    $check;
    $notices = array();
    $res2=db_query ("SELECT `id`, `responsible` FROM contacts WHERE `responsible` = '$adminId' AND `notice` = 1");
    while ($row2 = $res2->fetch_assoc()) $notices[$row2['responsible']]=$row2['id'];

// check
    if ($notices){
      return;
    } else {
      return 'display: none';
    }
}
// РАЗДЕЛ СОБЫТИЯ

function isExistrRequest($adminId) {
  $adminId = db_real_escape_string($adminId);

  $request;
  $res=db_query("SELECT `id`, `member_key`, `guest`, `stage`, `notice` FROM ftt_request WHERE `member_key` = '$adminId' AND `notice` <> 2 ORDER BY `id`");
  while ($row = $res->fetch_assoc()) $request=$row;

  if (isset($request['member_key'])) {
    return $request;
  } else {
    return 'does not exist';
  }
}

// FTT PARAM GET
function getValueFttParamByName($name) {
    $name = db_real_escape_string($name);
    $result = '';
    $res = db_query("SELECT `value` FROM ftt_param WHERE `name` = '$name'");
    while ($row = $res->fetch_assoc()) $result=$row['value'];

    return $result;
}

// FTT PARAM SET
function setValueFttParamByName($name, $value) {
    $name = db_real_escape_string($name);
    $value = db_real_escape_string($value);
    $res = db_query("UPDATE `ftt_param` SET `value`='$value' WHERE `name` = '$name'");

    return $res;
}

// получаем служения для мероприятия
function db_getServicesEvent($eventId, $adminId) {
    $eventId = db_real_escape_string($eventId);
    $adminId = db_real_escape_string($adminId);
    $result = array('admin' => "", 'list' => []);

    $res = db_query("SELECT es.*, s.name
      FROM event_services AS es
      LEFT JOIN service s ON s.key = es.service_key
      WHERE es.event_key = '$eventId'");
    while ($row = $res->fetch_assoc()) $result['list'][]=$row;

    $res2 = db_query("SELECT `member_key` FROM `event_access` WHERE `key` = '$eventId' AND `member_key` = '$adminId'");
    while ($row = $res2->fetch_assoc()) $result['admin']=$row['member_key'];


    return $result;
}

// получаем служащих для КШ
function db_getEventMembersStatusServ($adminId, $eventId) {
    $adminId = db_real_escape_string($adminId);
    $eventId = db_real_escape_string($eventId);

        $res=db_query ("SELECT DISTINCT m.key as id, m.name as name
            FROM access as a
            LEFT JOIN country c ON c.key = a.country_key
            LEFT JOIN region r ON r.key = a.region_key OR c.key=r.country_key
            INNER JOIN locality l ON l.region_key = r.key OR l.key=a.locality_key
            INNER JOIN member m ON m.locality_key = l.key
            INNER JOIN reg re ON re.member_key = m.key
            WHERE a.member_key='{$adminId}' AND re.event_key='{$eventId}' AND m.category_key != 'SC' ORDER BY m.name");

    $members = array();
    while ($row = $res->fetch_assoc()) $members[$row['id']]=$row['name'];
    return $members;
}

function dbSetEventMemberSite($memberId, $adminId, $get, $post) {

    $sql = "INSERT INTO `member_site`(`key`, `name`, `male`, `birth_date`, `locality_key`, `category_key`, `address`, `cell_phone`, `email`, `citizenship_key`, `changed`, `new_locality`, `comment`, `admin_key`, `russian_lg`, `event_key`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    if ($post["gender"] == "male" || $post["gender"] == "female") {
      $male = $post["gender"] == "male" ? 1 : 0;
    } else {
      $male = null;
    }
    $birth_date = empty($post['birth_date']) ? null : $post['birth_date'];
    $localityKey = empty($post['locality_key']) ? null : $post['locality_key'];
    $newLocality = empty($post['new_locality']) ? null : $post['new_locality'];
    $address = empty($post['address']) ? '' : $post['address'];
    $categoryKey = isset($post['category_key']) ? $post['category_key'] : null;
    $comment = isset($post['comment']) ? $post['comment'] : '';

    $params = [$memberId, $post['name'], $male, $birth_date, $localityKey, $categoryKey, $address, $post['cell_phone'], $post['email'], $post['citizenship_key'], 1, $newLocality, $comment, $adminId, $post['russian_lg'], $get['event']];
    prepareQuery($sql, $params);
}
