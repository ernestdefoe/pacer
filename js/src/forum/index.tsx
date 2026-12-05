import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import LinkButton from 'flarum/common/components/LinkButton';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';

export { default as extend } from './extend';

app.initializers.add('ernestdefoe-pacer', () => {
  // The items page in the sidebar, under All Discussions.
  extend('flarum/forum/components/IndexSidebar', 'navItems', function (items: ItemList<Mithril.Children>) {
    items.add(
      'ernestdefoe-pacer-items',
      <LinkButton href={app.route('ernestdefoe-pacer.items')} icon="fas fa-cube">
        {app.translator.trans('ernestdefoe-pacer.forum.nav.items')}
      </LinkButton>,
      85
    );
  });

  // Each member can turn the notification off in their settings.
  extend(
    'flarum/forum/components/NotificationGrid',
    'notificationTypes',
    function (items: ItemList<{ name: string; icon: string; label: Mithril.Children }>) {
      items.add('pacerItemCreated', {
        name: 'pacerItemCreated',
        icon: 'fas fa-cube',
        label: app.translator.trans('ernestdefoe-pacer.forum.notifications.item_created_preference'),
      });
    }
  );
});
