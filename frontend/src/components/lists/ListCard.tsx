import { Link } from 'react-router-dom';
import type { TodoList } from '../../types';
import SharedBadge from './SharedBadge';
import { formatDate } from '../../lib/utils';

interface Props {
  list: TodoList;
}

export default function ListCard({ list }: Props) {
  return (
    <Link
      to={`/lists/${list.id}`}
      className="block bg-white rounded-lg border border-gray-200 p-5 hover:shadow-md transition-shadow"
    >
      <div className="flex items-start justify-between mb-2">
        <h3 className="font-semibold text-gray-900 truncate">{list.title}</h3>
        {list.is_shared && <SharedBadge />}
      </div>
      {list.description && (
        <p className="text-sm text-gray-500 mb-3 line-clamp-2">{list.description}</p>
      )}
      <div className="flex items-center justify-between text-xs text-gray-400">
        <span>{list.tasks_count ?? 0} tasks</span>
        <span>{formatDate(list.created_at)}</span>
      </div>
      {list.members && list.members.length > 1 && (
        <div className="mt-3 flex -space-x-2">
          {list.members.map((m) => (
            <div
              key={m.id}
              className="w-7 h-7 rounded-full bg-indigo-500 text-white text-xs flex items-center justify-center border-2 border-white font-medium"
              title={m.user?.name}
            >
              {m.user?.name?.charAt(0).toUpperCase()}
            </div>
          ))}
        </div>
      )}
    </Link>
  );
}
