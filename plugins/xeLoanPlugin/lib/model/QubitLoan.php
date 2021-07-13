<?php


/**
 * Skeleton subclass for representing a row from the 'loan' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 *
 * @package    plugins.xeLoanPlugin.lib.model
 */
class QubitLoan extends BaseLoan
{
  public function __toString()
  {
    return (string) $this->identifier;
  }

  protected function insert($connection = null)
  {

    if (!$this->identifier)
    {
      $this->identifier = self::generateLoanIdentifier(true);
    }
    if (!isset($this->slug))
    {
      $this->slug = QubitSlug::slugify($this->__get('identifier', array('sourceCulture' => true)));
    }

    $this->setLoanStatus();

    parent::insert($connection);
  }

  static protected function validLoanTypes()
  {
    return array(QubitTerm::LOAN_TYPE_DILIGENCE,
                 QubitTerm::LOAN_TYPE_LOAN,
                 QubitTerm::LOAN_TYPE_REPRODUCTION,
                 QubitTerm::LOAN_TYPE_ROOM_CONSULTATION,
                 QubitTerm::LOAN_TYPE_HISTORIC);
  }

  public function save($connection = null)
  {
    $this->setLoanStatus();
    if (!in_array($this->loanTypeId, QubitLoan::validLoanTypes()))
    {
      $this->loanTypeId = QubitTerm::LOAN_TYPE_LOAN;
    }
    $this->description = " ";
    parent::save($connection);

    QubitSearch::getInstance()->update($this);

    return $this;
  }

  public function setPrivateNote($content)
  {
    $note = new QubitNote;
    $note->content = $content;
    $note->typeId = QubitTerm::LOAN_PRIVATE_NOTE_ID;
    $note->userId = sfContext::getInstance()->user->getAttribute('user_id');

    $this->notes[] = $note;
  }

  public function cancel($connection = null)
  {
    $this->setLoanStatus(QubitTerm::LOAN_STATUS_CANCELLED);

    $status = QubitTerm::getById(QubitTerm::LOAN_STATUS_CANCELLED)->getName(array('culture'=>  sfContext::getInstance()->user->getCulture()));
    $content = date('Y-m-d') . " : $status";

    $this->setPrivateNote($content);

    parent::save($connection);

    QubitSearch::getInstance()->update($this);

    return $this;
  }

  public function annul($connection = null)
  {
    $this->setLoanStatus(QubitTerm::LOAN_STATUS_ANNULLED);

    $status = QubitTerm::getById(QubitTerm::LOAN_STATUS_ANNULLED)->getName(array('culture'=>  sfContext::getInstance()->user->getCulture()));
    $content = date('Y-m-d') . " : $status";

    $this->setPrivateNote($content);

    parent::save($connection);

    QubitSearch::getInstance()->update($this);

    return $this;
  }

  public function reject($connection = null)
  {
    $this->setLoanStatus(QubitTerm::LOAN_STATUS_REJECTED);

    $status = QubitTerm::getById(QubitTerm::LOAN_STATUS_REJECTED)->getName(array('culture'=>  sfContext::getInstance()->user->getCulture()));
    $content = date('Y-m-d') . " : $status";

    $this->setPrivateNote($content);

    parent::save($connection);

    QubitSearch::getInstance()->update($this);

    return $this;
  }

  public function delete($connection = null)
  {
    // Delete subject relations
    $criteria = new Criteria;
    $criteria = $this->addrelationsRelatedBysubjectIdCriteria($criteria);
    if ($subjectRelations = QubitRelation::get($criteria))
    {
      foreach ($subjectRelations as $item)
      {
        $item->indexSubjectOnDelete = false;
        $item->delete();
      }
    }

    // Delete object relations
    $criteria = new Criteria;
    $criteria = $this->addrelationsRelatedByobjectIdCriteria($criteria);
    if ($objectRelations = QubitRelation::get($criteria))
    {
      foreach ($objectRelations as $item)
      {
        $item->indexObjectOnDelete = false;
        $item->delete();
      }
    }

    QubitSearch::getInstance()->delete($this);

    return parent::delete($connection);
  }

  public static function getLoanNumber($incrementCounter)
  {
    $setting = QubitSetting::getByName('loan_counter');

    if ($incrementCounter)
    {
      $setting->value = $setting->getValue() +1;
      $setting->save();

      return ($setting->getCulture().$setting->getValue());
    }

    return ($setting->getCulture().(string)($setting->getValue() + 1));
    //  return uniqid();
  }
  public static function generateLoanIdentifier($incrementCounter = false)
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
          $number = QubitLoan::getLoanNumber($incrementCounter);

          return str_pad($number, $pad, 0, STR_PAD_LEFT);
          // return sprintf('%0' . $pad . 'd', $number);
        }
        else
        {
          return $match[2];
        }
      }
    }, sfConfig::get('app_loan_mask'));
  }

  /**
   *
   * @param QubitInformationObject $informationObject
   * @param array $statusFilter
   * @return array of Loans related with ascendant and with $informationObject
   */
  public static function getAscendantLoans($informationObject, $statusFilter = array())
  {
    if ($informationObject->parentId == QubitInformationObject::ROOT_ID)
    {
      //It is the top ascendant
      return self::getLoans($informationObject, $statusFilter);
    }
    else
    {
      $parent = QubitInformationObject::getById($informationObject->parentId);
      return array_merge(self::getAscendantLoans($parent, $statusFilter), self::getLoans($informationObject, $statusFilter));
    }
  }

  public static function getActiveLoans($informationObject)
  {
    return self::getLoans($informationObject, array(QubitTerm::LOAN_STATUS_LOANED, QubitTerm::LOAN_STATUS_REQUESTED));
  }

  /**
   * Return one array of loans, filter by status, related with the InformationObject or null
   * @param QubitInformationObject $informationObject
   * @return array of QubitLoan
   */
  public static function getLoans($informationObject, $statusFilter = array())
  {
    if ((!is_array($statusFilter)) || (count($statusFilter) < 1) )
    {
      return array();
    }
    else
    {
      $loanRelations = QubitRelation::getRelationsBySubjectId($informationObject->id, array('typeId' => QubitTerm::LOAN_ID));
      $activeLoans = array();
      if (0 < count($loanRelations))
      {
        foreach ($loanRelations as $loanRelationItem)
        {
          if (in_array($loanRelationItem->object->statusTypeId, $statusFilter))
          {
            $activeLoans[] = $loanRelationItem->object;
          }
        }
      }
      else
      {
        // No active or inactive loans related with this QubitInformationObject
        return array();
      }
      return $activeLoans;
    }
  }

  /**
   *
   * @return null | QubitRepository
   */
  protected function getRepository()
  {
    if (!isset($this->repositoryId))
    {
      return NULL;

    }
    else
    {
      return QubitRepository::getById($this->repositoryId);
    }
  }

  /**
   * check if one QubitInformationObject is loaned or not
   * @param QubitInformationObject $informationObject
   */
  public static function isLoaned($informationObject)
  {
    $loans = self::getAscendantLoans($informationObject, array(QubitTerm::LOAN_STATUS_LOANED));

    if (is_array($loans) && count($loans) > 0)
    {
      return true;
    }
    else
    {
      return false;
    }
  }

  public static function isLockedByChild($informationObject)
  {
    foreach ($informationObject->descendants->andSelf()->orderBy('rgt') as $item)
    {
      if (0 < count(self::getLoans($informationObject, array(QubitTerm::LOAN_STATUS_LOANED))))
      {
        return true;
      }
    }

    return false;
  }

  public function isPrintable()
  {
    return in_array($this->statusTypeId, array(QubitTerm::LOAN_STATUS_LOANED, QubitTerm::LOAN_STATUS_RETURNED));
  }

  public function getLoanStatus()
  {
    return (QubitTerm::getById($this->statusTypeId)->getName(array('cultureFallback' => true)));
  }

  public function getLoanType()
  {
    return (QubitTerm::getById($this->loanTypeId)->getName(array('cultureFallback' => true)));
  }

  public function getInformationObjects()
  {
    $loanRelations = $this->relationsRelatedByobjectId;
    // $loanRelations = QubitRelation::getRelationsByObjectId($this->id, ['typeId' => QubitTerm::LOAN_ID]);
    $ret = [];
    if (count($loanRelations))
    {
      foreach ($loanRelations as $loanRelation)
      {
        $ret[] = $loanRelation->subject;
      }
    }
    return $ret;
  }

  protected function checkLoanableInformationObjects()
  {
    $ios = $this->getInformationObjects();
      foreach ($ios as $io)
      {
        $loanRelations = QubitRelation::getRelationsBySubjectId($io->id, ['typeId' => QubitTerm::LOAN_ID]);
        foreach ($loanRelations as $loanRelation)
        {
          if ($loanRelation->object->statusTypeId == QubitTerm::LOAN_STATUS_LOANED)
          {
            return false;
          }
        }
      }

      return true;
    }

    public function generateLoanStatus() {
      if ($this->returnDate)
      {
        return QubitTerm::LOAN_STATUS_RETURNED;
      }
      else if ($this->exitDate && $this->checkLoanableInformationObjects())
      {
        return QubitTerm::LOAN_STATUS_LOANED;
      }
      else
      {
        return QubitTerm::LOAN_STATUS_REQUESTED;
      }
    }

  /**
   *
   * @param type $options
   */
  protected function setLoanStatus($newStatus = null)
  {
    if (isset($newStatus) &&
        in_array($newStatus, array(QubitTerm::LOAN_STATUS_ANNULLED, QubitTerm::LOAN_STATUS_REJECTED, QubitTerm::LOAN_STATUS_CANCELLED)))
    {
      $this->statusTypeId = $newStatus;
    }
    else
    {
      $this->statusTypeId = $this->generateLoanStatus();
    }
  }

  public function getBorrower()
  {
    $criteria = new Criteria;
    $criteria->add(QubitRelation::SUBJECT_ID, $this->id);

    $relationBorrower = QubitRelation::getOne($criteria);

    if ($relationBorrower)
    {
      return $relationBorrower->object;
    }
    else
    {
      return null;
    }
  }

  public function toArray()
  {
    return array(
      'repositoryId' => $this->repositoryId,
      'loanTypeId'    => $this->loanTypeId,
      'statusTypeId'  => $this->statusTypeId,
      'exitDate'      => $this->exitDate,
      'returnDate'    => $this->returnDate,
      'requestDate'   => $this->requestDate,
      'identifier'    => $this->identifier,
      'createdAt'     => $this->createdAt,
      'updatedAt'     => $this->updatedAt,
      'sourceCulture' => $this->sourceCulture
    );
  }

} // QubitLoan
