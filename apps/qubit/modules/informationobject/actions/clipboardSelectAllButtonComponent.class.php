<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

class InformationObjectClipboardSelectAllButtonComponent extends sfComponent
{
  public function execute($request)
  {

    $i18n = $this->context->i18n;

    $requestParameters = $request->getGetParameters();

    if ($this->pager->getPage() == $requestParameters['previousPage'])
    {
      $this->select = $requestParameters['select'];

      if ($this->select == true)
      {
        foreach ($this->pager->getResults() as $hit)
        {

          if ($this->context->user->getClipboard()->has($hit->slug))
          {
            $this->context->user->getClipboard()->toggle($hit->slug);
          }

          $this->context->user->getClipboard()->toggle($hit->slug);
        }

        $this->select = false;
        $this->class = 'clipboard-select-wide added';
        $this->title = $i18n->__('Delete results from clipboard');

        $this->previousPage = $this->pager->getPage();

        return sfView::SUCCESS;
      }

      if ($this->select == false)
      {
        foreach ($this->pager->getResults() as $hit)
        {
          if (!($this->context->user->getClipboard()->has($hit->slug)))
          {
            $this->context->user->getClipboard()->toggle($hit->slug);
          }

          $this->context->user->getClipboard()->toggle($hit->slug);
        }

        $this->select = true;
        $this->class = 'clipboard-select-wide';
        $this->title = $i18n->__('Add clipboard results');

        $this->previousPage = $this->pager->getPage();

        return sfView::SUCCESS;
      }
    }

    foreach ($this->pager->getResults() as $hit)
    {
      if (!($this->context->user->getClipboard()->has($hit->slug)))
      {
        $this->select = true;
        $this->class = 'clipboard-select-wide';
        $this->title = $i18n->__('Add clipboard results');
        $this->previousPage = $this->pager->getPage();

        return sfView::SUCCESS;
      }
    }

    $this->select = false;
    $this->class = 'clipboard-select-wide added';
    $this->title = $i18n->__('Delete results from clipboard');
    $this->previousPage = $this->pager->getPage();
  }
}
