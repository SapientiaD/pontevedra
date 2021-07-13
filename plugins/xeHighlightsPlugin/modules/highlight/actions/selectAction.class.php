<?php
/**
 * This file is part of Xercode HighLight Plugin
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class HighlightSelectAction extends sfAction
{
  public function execute($request)
  {
    $this->params = $request->getParameterHolder()->getAll();

    if (isset($this->params['io']))
    {
      QubitHighlight::selectInformationObject($this->params['io']);
      $this->redirect(array('module' => 'highlight', 'action' => 'browse'));
    }
  }
}
