<?php

/**
 *
 *
 *
 * @author     Edgar <edgar.rodriguez@xercode.es>
 */
class MenuBrowseDepoMenuComponent extends sfComponent
{
  public function execute($request)
  {
    // Get menu objects
    $this->browseMenu = QubitMenu::getById(QubitMenu::BROWSE_ID);

    if (!$this->browseMenu instanceof QubitMenu)
    {
      return sfView::NONE;
    }
  }
}
