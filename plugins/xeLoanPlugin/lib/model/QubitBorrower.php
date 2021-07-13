<?php


/**
 * Skeleton subclass for representing a row from the 'borrower' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 *
 * @package    plugins.xeLoanPlugin.lib.model
 */
class QubitBorrower extends BaseBorrower {

  public static function getInstitutionIdentifierNumber($incrementCounter)
  {
    $setting = QubitSetting::getByName('borrower_identifier_counter');

    if ($incrementCounter)
    {
      $setting->value = $setting->getValue() + 1;
      $setting->save();

      return (str_pad($setting->getValue(),8,'0',STR_PAD_LEFT));
    }

    return (str_pad((int)($setting->getValue() + 1),8,'0',STR_PAD_LEFT));
  }

  public static function generateInstitutionIdentifier($incrementCounter = false)
  {
    return preg_replace_callback('/([#%])([A-z]+)/', function($match) use ($incrementCounter)
    {
      if ('%' == $match[1])
      {
        return strftime('%'.$match[2]);
      }
      else if ('#' == $match[1])
      {
        if (0 < preg_match('/^i+$/', $match[2], $matches))
        {
          $pad = strlen($matches[0]);
          $number = QubitBorrower::getInstitutionIdentifierNumber($incrementCounter);

          return str_pad($number, $pad, 0, STR_PAD_LEFT);
          // return sprintf('%0' . $pad . 'd', $number);
        }
        else
        {
          return $match[2];
        }
      }
    }, QubitSetting::getByName('borrower_identifier_mask'));
  }

  protected function insert($connection = null)
  {
    if (!$this->institutionResponsibleIdentifier)
    {
        $this->institutionResponsibleIdentifier = self::generateInstitutionIdentifier(true);
    }

    return parent::insert($connection);

  }
} // QubitBorrower
