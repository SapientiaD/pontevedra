<?php

require 'File/MARC.php';

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of YazMarc.
 *
 * @author Edgar
 */
class YazMarc
{
  public static function Query($and_or, $excluding, $operator, $value, $offset, $length, $authtypecode, $sortby, $metadataformat = 'raw')
  {
    $query = '';

    if ($authtypecode)
    {
      switch ($authtypecode)
      {
        case 'TOPIC_TERM':
          $subfield = '150';

          break;

        case 'GEOGR_NAME':
          $subfield = '151';

          break;

        case 'CORPO_NAME':
          $subfield = '110';

          break;

        case 'PERSO_NAME':
          $subfield = '100';

          break;

        default:
          $subfield = '150';
      }

      $query .= ' @and @attr 1=authtype @attr 5=100 '.$authtypecode;
    }

    $attr = '';

    if (empty($value))
    {
      return array();
    }

    $attr .= ' @attr 1=Any ';

    if ('is' == $operator)
    {
      $attr .= ' @attr 4=1  @attr 5=100 '; //#Phrase, No truncation,all of subfield field must match
    }
    elseif ('=' == $operator)
    {
      $attr .= ' @attr 4=107 ';    //Number Exact match
    }
    elseif ('start' == $operator)
    {
      $attr .= ' @attr 3=2 @attr 4=1 @attr 5=1 ';    //Firstinfield Phrase, Right truncated
    }
    elseif ('exact' == $operator)
    {
      $attr .= ' @attr 4=1  @attr 5=100 @attr 6=3 '; //#Phrase, No truncation,all of subfield field must match
    }
    else
    {
      $attr .= ' @attr 5=1 @attr 4=6 ';    //# Word list, right truncated, anywhere

      if ('Relevance' == $sortby)
      {
        $attr .= '@attr 2=102 ';
      }
    }

    str_replace('"', '\\"', $value); // Escape the double-quotes in the search value
    $attr .= '"'.$value.'"';

    $query .= $attr;

    //# Adding order
    $orderstring = '';

    if ('HeadingAsc' == $sortby)
    {
      $orderstring = '@attr 7=1 @attr 1=Heading 0';
    }
    elseif ('HeadingDsc' == $sortby)
    {
      $orderstring = '@attr 7=2 @attr 1=Heading 0';
    }
    elseif ('AuthidAsc' == $sortby)
    {
      $orderstring = '@attr 7=1 @attr 4=109 @attr 1=Local-Number 0';
    }
    elseif ('AuthidDsc' == $sortby)
    {
      $orderstring = '@attr 7=2 @attr 4=109 @attr 1=Local-Number 0';
    }

    $query = ($query ? $query : "@attr 1=_ALLRECORDS @attr 2=103 ''");

    if ($orderstring)
    {
      $query = "@or {$orderstring} {$query}";
    }

    $results = array();
    $records = array();

    $results['query'] = $query;

    $yazconn = yaz_connect(sfConfig::get('sf_yaz_connect')); //"192.168.0.70:9999/authorities");
    yaz_syntax($yazconn, 'usmarc');
    yaz_range($yazconn, $offset, $length);
    yaz_search($yazconn, 'rpn', $query);

    yaz_wait();

    $error = yaz_error($yazconn);

    if (!empty($error))
    {
      $results['error'] = $error;
    }
    else
    {
      $hits = yaz_hits($yazconn);
      $results['hits'] = $hits;
    }

    if ($hits > 0)
    {
      for ($p = 0; $p <= $hits; ++$p)
      {
        $record = yaz_record($yazconn, $p, $metadataformat);

        if ($record)
        {
          $file_marc = new File_MARC($record, File_MARC::SOURCE_STRING);
          $file_marc_record = $file_marc->next();

          if ($file_marc_record->getField($subfield))
          {
            $subject = array('field' => $file_marc_record->getField($subfield));

            foreach ($subject['field']->getSubfields() as $code => $value)
            {
              $subject['subfields'][$code] = $value;
            }

            $fields[] = $subject;
          }
        }

        $records[] = $record;

        if (empty($record))
        {
          continue;
        }
      }

      $results['records'] = $records;
      $results['fields'] = $fields;
    }

    return $results;
  }
}
