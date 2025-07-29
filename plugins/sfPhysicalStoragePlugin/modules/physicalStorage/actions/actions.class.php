<?php
/**
 * physicalStorage actions.
 *
 * This action class implements the basic CRUD operations and additional
 * features such as search and report generation for the physical
 * storage module.  The methods are intentionally lightweight and
 * defer complex business logic to the model and helper methods.  They
 * correspond to the routing rules defined in config/routing.yml.
 */
class physicalStorageActions extends sfActions
{
  /**
   * Executes index action.
   *
   * Displays a paginated list of all physical storage records.  Users can
   * optionally filter results using the PhysicalStorageFilterForm.
   */
  public function executeIndex(sfWebRequest $request)
  {
    $this->filterForm = new PhysicalStorageFilterForm();
    // Apply filters if submitted
    $query = Doctrine_Core::getTable('PhysicalStorage')->createQuery('ps');
    if ($request->isMethod(sfRequest::POST)) {
      $this->filterForm->bind($request->getParameter($this->filterForm->getName()));
      if ($this->filterForm->isValid()) {
        $values = $this->filterForm->getValues();
        if ($values['title']) {
          $query->andWhere('ps.title LIKE ?', '%'.$values['title'].'%');
        }
        if ($values['storage_type_id']) {
          $query->andWhere('ps.storage_type_id = ?', $values['storage_type_id']);
        }
        if ($values['physical_preservation_status']) {
          $query->andWhere('ps.physical_preservation_status = ?', $values['physical_preservation_status']);
        }
        if ($values['location']) {
          $query->andWhere('ps.location LIKE ?', '%'.$values['location'].'%');
        }
      }
    }
    $this->physical_storages = $query->execute();
  }

  /**
   * Shows a single record.
   */
  public function executeShow(sfWebRequest $request)
  {
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
  }

  /**
   * Displays new form.
   */
  public function executeNew(sfWebRequest $request)
  {
    $this->form = new PhysicalStorageForm();
  }

  /**
   * Handles creation of new records.
   */
  public function executeCreate(sfWebRequest $request)
  {
    $this->forward404Unless($request->isMethod(sfRequest::POST));
    $this->form = new PhysicalStorageForm();
    $this->processForm($request, $this->form);
    $this->setTemplate('new');
  }

  /**
   * Displays edit form for an existing record.
   */
  public function executeEdit(sfWebRequest $request)
  {
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
    $this->form = new PhysicalStorageForm($this->physical_storage);
  }

  /**
   * Handles updates to existing records.
   */
  public function executeUpdate(sfWebRequest $request)
  {
    $this->forward404Unless($request->isMethod(sfRequest::POST) || $request->isMethod(sfRequest::PUT));
    $this->physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($this->physical_storage);
    $this->form = new PhysicalStorageForm($this->physical_storage);
    $this->processForm($request, $this->form);
    $this->setTemplate('edit');
  }

  /**
   * Deletes a record.
   */
  public function executeDelete(sfWebRequest $request)
  {
    $request->checkCSRFProtection();
    $physical_storage = Doctrine_Core::getTable('PhysicalStorage')->find($request->getParameter('id'));
    $this->forward404Unless($physical_storage);
    $physical_storage->delete();
    $this->redirect('physicalStorage/index');
  }

  /**
   * Performs a search across the physical storage catalogue.  This action
   * leverages the PhysicalStorageSearchForm to capture a free‑text query
   * and delegates the heavy lifting to the model table.  Results are
   * assigned to the template for rendering.
   */
  public function executeSearch(sfWebRequest $request)
  {
    $this->searchForm = new PhysicalStorageSearchForm();
    $this->results = array();
    if ($request->isMethod(sfRequest::POST)) {
      $this->searchForm->bind($request->getParameter($this->searchForm->getName()));
      if ($this->searchForm->isValid()) {
        $queryString = $this->searchForm->getValue('query');
        $this->results = Doctrine_Core::getTable('PhysicalStorage')->createQuery('ps')
          ->where('ps.title LIKE ? OR ps.location LIKE ?', array('%'.$queryString.'%', '%'.$queryString.'%'))
          ->execute();
      }
    }
  }

  /**
   * Generates a simple report summarising the number of storage entries
   * and returning a Doctrine collection.  In a full implementation this
   * could return aggregated statistics or export CSV/PDF files【989512024530743†L655-L663】.
   */
  public function executeReport(sfWebRequest $request)
  {
    $this->report = Doctrine_Core::getTable('PhysicalStorage')->generateReport();
  }

  /**
   * Helper method to process form submissions for create and update
   * actions.  It binds the form, validates and saves the model on
   * success.  On success the user is redirected back to the edit
   * screen.
   */
  protected function processForm(sfWebRequest $request, sfForm $form)
  {
    $form->bind($request->getParameter($form->getName()), $request->getFiles($form->getName()));
    if ($form->isValid()) {
      $physical_storage = $form->save();
      $this->redirect('physicalStorage/edit?id='.$physical_storage->getId());
    }
  }
}