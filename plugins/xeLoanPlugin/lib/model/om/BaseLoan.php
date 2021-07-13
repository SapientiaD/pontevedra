<?php

abstract class BaseLoan extends QubitObject implements ArrayAccess
{
  const
    DATABASE_NAME = 'propel',

    TABLE_NAME = 'loan',

    ID = 'loan.ID',
    REPOSITORY_ID = 'loan.REPOSITORY_ID',
    LOAN_TYPE_ID = 'loan.LOAN_TYPE_ID',
    STATUS_TYPE_ID = 'loan.STATUS_TYPE_ID',
    EXIT_DATE = 'loan.EXIT_DATE',
    RETURN_DATE = 'loan.RETURN_DATE',
    EXPIRATION_DATE = 'loan.EXPIRATION_DATE',
    REQUEST_DATE = 'loan.REQUEST_DATE',
    IDENTIFIER = 'loan.IDENTIFIER',
    CREATED_AT = 'loan.CREATED_AT',
    UPDATED_AT = 'loan.UPDATED_AT',
    SOURCE_CULTURE = 'loan.SOURCE_CULTURE';

  public static function addSelectColumns(Criteria $criteria)
  {
    parent::addSelectColumns($criteria);

    $criteria->addJoin(QubitLoan::ID, QubitObject::ID);

    $criteria->addSelectColumn(QubitLoan::ID);
    $criteria->addSelectColumn(QubitLoan::REPOSITORY_ID);
    $criteria->addSelectColumn(QubitLoan::LOAN_TYPE_ID);
    $criteria->addSelectColumn(QubitLoan::STATUS_TYPE_ID);
    $criteria->addSelectColumn(QubitLoan::EXIT_DATE);
    $criteria->addSelectColumn(QubitLoan::RETURN_DATE);
    $criteria->addSelectColumn(QubitLoan::EXPIRATION_DATE);
    $criteria->addSelectColumn(QubitLoan::REQUEST_DATE);
    $criteria->addSelectColumn(QubitLoan::IDENTIFIER);
    $criteria->addSelectColumn(QubitLoan::CREATED_AT);
    $criteria->addSelectColumn(QubitLoan::UPDATED_AT);
    $criteria->addSelectColumn(QubitLoan::SOURCE_CULTURE);

    return $criteria;
  }

  public static function get(Criteria $criteria, array $options = array())
  {
    if (!isset($options['connection']))
    {
      $options['connection'] = Propel::getConnection(QubitLoan::DATABASE_NAME);
    }

    self::addSelectColumns($criteria);

    return QubitQuery::createFromCriteria($criteria, 'QubitLoan', $options);
  }

  public static function getAll(array $options = array())
  {
    return self::get(new Criteria, $options);
  }

  public static function getOne(Criteria $criteria, array $options = array())
  {
    $criteria->setLimit(1);

    return self::get($criteria, $options)->__get(0, array('defaultValue' => null));
  }

  public static function getById($id, array $options = array())
  {
    $criteria = new Criteria;
    $criteria->add(QubitLoan::ID, $id);

    if (1 == count($query = self::get($criteria, $options)))
    {
      return $query[0];
    }
  }

  public function __construct()
  {
    parent::__construct();

    $this->tables[] = Propel::getDatabaseMap(QubitLoan::DATABASE_NAME)->getTable(QubitLoan::TABLE_NAME);
  }

  public function __isset($name)
  {
    $args = func_get_args();

    $options = array();
    if (1 < count($args))
    {
      $options = $args[1];
    }

    try
    {
      return call_user_func_array(array($this, 'QubitObject::__isset'), $args);
    }
    catch (sfException $e)
    {
    }

    if ('loanI18ns' == $name)
    {
      return true;
    }

    try
    {
      if (!$value = call_user_func_array(array($this->getCurrentloanI18n($options), '__isset'), $args) && !empty($options['cultureFallback']))
      {
        return call_user_func_array(array($this->getCurrentloanI18n(array('sourceCulture' => true) + $options), '__isset'), $args);
      }

      return $value;
    }
    catch (sfException $e)
    {
    }

    throw new sfException("Unknown record property \"$name\" on \"".get_class($this).'"');
  }

  public function __get($name)
  {
    $args = func_get_args();

    $options = array();
    if (1 < count($args))
    {
      $options = $args[1];
    }

    try
    {
      return call_user_func_array(array($this, 'QubitObject::__get'), $args);
    }
    catch (sfException $e)
    {
    }

    if ('loanI18ns' == $name)
    {
      if (!isset($this->refFkValues['loanI18ns']))
      {
        if (!isset($this->id))
        {
          $this->refFkValues['loanI18ns'] = QubitQuery::create();
        }
        else
        {
          $this->refFkValues['loanI18ns'] = self::getloanI18nsById($this->id, array('self' => $this) + $options);
        }
      }

      return $this->refFkValues['loanI18ns'];
    }

    try
    {
      if (1 > strlen($value = call_user_func_array(array($this->getCurrentloanI18n($options), '__get'), $args)) && !empty($options['cultureFallback']))
      {
        return call_user_func_array(array($this->getCurrentloanI18n(array('sourceCulture' => true) + $options), '__get'), $args);
      }

      return $value;
    }
    catch (sfException $e)
    {
    }

    throw new sfException("Unknown record property \"$name\" on \"".get_class($this).'"');
  }

  public function __set($name, $value)
  {
    $args = func_get_args();

    $options = array();
    if (2 < count($args))
    {
      $options = $args[2];
    }

    call_user_func_array(array($this, 'QubitObject::__set'), $args);

    call_user_func_array(array($this->getCurrentloanI18n($options), '__set'), $args);

    return $this;
  }

  public function __unset($name)
  {
    $args = func_get_args();

    $options = array();
    if (1 < count($args))
    {
      $options = $args[1];
    }

    call_user_func_array(array($this, 'QubitObject::__unset'), $args);

    call_user_func_array(array($this->getCurrentloanI18n($options), '__unset'), $args);

    return $this;
  }

  public function clear()
  {
    foreach ($this->loanI18ns as $loanI18n)
    {
      $loanI18n->clear();
    }

    return parent::clear();
  }

  public function save($connection = null)
  {
    parent::save($connection);

    foreach ($this->loanI18ns as $loanI18n)
    {
      $loanI18n->id = $this->id;

      $loanI18n->save($connection);
    }

    return $this;
  }

  public static function addJoinrepositoryCriteria(Criteria $criteria)
  {
    $criteria->addJoin(QubitLoan::REPOSITORY_ID, QubitRepository::ID);

    return $criteria;
  }

  public static function addJoinloanTypeCriteria(Criteria $criteria)
  {
    $criteria->addJoin(QubitLoan::LOAN_TYPE_ID, QubitTerm::ID);

    return $criteria;
  }

  public static function addJoinstatusTypeCriteria(Criteria $criteria)
  {
    $criteria->addJoin(QubitLoan::STATUS_TYPE_ID, QubitTerm::ID);

    return $criteria;
  }

  public static function addloanI18nsCriteriaById(Criteria $criteria, $id)
  {
    $criteria->add(QubitLoanI18n::ID, $id);

    return $criteria;
  }

  public static function getloanI18nsById($id, array $options = array())
  {
    $criteria = new Criteria;
    self::addloanI18nsCriteriaById($criteria, $id);

    return QubitLoanI18n::get($criteria, $options);
  }

  public function addloanI18nsCriteria(Criteria $criteria)
  {
    return self::addloanI18nsCriteriaById($criteria, $this->id);
  }

  public function getCurrentloanI18n(array $options = array())
  {
    if (!empty($options['sourceCulture']))
    {
      $options['culture'] = $this->sourceCulture;
    }

    if (!isset($options['culture']))
    {
      $options['culture'] = sfPropel::getDefaultCulture();
    }

    $loanI18ns = $this->loanI18ns->indexBy('culture');
    if (!isset($loanI18ns[$options['culture']]))
    {
      $loanI18ns[$options['culture']] = new QubitLoanI18n;
    }

    return $loanI18ns[$options['culture']];
  }
}
