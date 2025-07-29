<?php
/**
 * physicalStorageAdmin actions.
 *
 * Provides administrative CRUD operations for managing physical storage
 * entries.  This module mirrors the public actions but may expose
 * additional functionality such as batch operations or restricted
 * management features.  For simplicity, the logic closely follows
 * physicalStorageActions with minimal differences.
 */
class physicalStorageAdminActions extends sfActions
{
  public function executeIndex(sfWebRequest $request)
  {
    $this->physical_storages = Doctrine_Core::getTable('PhysicalStorage')->createQuery('ps')->execute();
  }

  public function executeShow(sfWebRequest $request)
  {
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
  }

  public function executeNew(sfWebRequest $request)
  {
    $this->form = new PhysicalStorageForm();
  }

  public function executeCreate(sfWebRequest $request)
  {
    $this->forward404Unless($request->isMethod(sfRequest::POST));
    $this->form = new PhysicalStorageForm();
    $this->processForm($request, $this->form);
    $this->setTemplate('new');
  }

  public function executeEdit(sfWebRequest $request)
  {
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
    $this->form = new PhysicalStorageForm($this->physical_storage);
  }

  public function executeUpdate(sfWebRequest $request)
  {
    $this->forward404Unless($request->isMethod(sfRequest::POST) || $request->isMethod(sfRequest::PUT));
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
    $this->form = new PhysicalStorageForm($this->physical_storage);
    $this->processForm($request, $this->form);
    $this->setTemplate('edit');
  }

  public function executeDelete(sfWebRequest $request)
  {
    $request->checkCSRFProtection();
    $physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($physical_storage);
    $physical_storage->delete();
    $this->redirect('physicalStorageAdmin/index');
  }

  /**
   * Shared helper used by create and update actions.
   */
  protected function processForm(sfWebRequest $request, sfForm $form)
  {
    $form->bind($request->getParameter($form->getName()), $request->getFiles($form->getName()));
    if ($form->isValid()) {
      $physical_storage = $form->save();
      $this->redirect('physicalStorageAdmin/edit?id='.$physical_storage->getId());
    }
  }
}