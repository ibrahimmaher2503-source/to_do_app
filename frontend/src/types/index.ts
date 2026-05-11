export interface User {
  id: number;
  name: string;
  email: string;
  created_at: string;
}

export interface TodoList {
  id: number;
  title: string;
  description: string | null;
  owner_id: number;
  is_shared: boolean;
  order_version: number;
  owner?: User;
  members?: ListMember[];
  tasks?: Task[];
  tasks_count?: number;
  created_at: string;
  updated_at: string;
}

export interface ListMember {
  id: number;
  user_id: number;
  user?: User;
  role: 'owner' | 'collaborator';
  permissions: Record<string, boolean> | null;
  joined_at: string;
}

export interface Task {
  id: number;
  todo_list_id: number;
  title: string;
  description: string | null;
  status: 'pending' | 'in_progress' | 'completed';
  priority: 'low' | 'medium' | 'high';
  due_date: string | null;
  assigned_to: number | null;
  assignee?: User | null;
  sequence: number;
  created_by: number;
  creator?: User;
  updated_by: number | null;
  completed_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface AppNotification {
  id: string;
  type: string;
  data: {
    type: string;
    message: string;
    list_id?: number;
    list_title?: string;
    task_id?: number;
    task_title?: string;
    acting_user_id?: number;
    acting_user_name?: string;
    [key: string]: unknown;
  };
  read_at: string | null;
  created_at: string;
}

export interface ActivityLog {
  id: number;
  user_id: number;
  user?: User;
  todo_list_id: number | null;
  task_id: number | null;
  event_type: string;
  metadata: Record<string, unknown> | null;
  created_at: string;
}

export interface ReorderPayload {
  ordered_task_ids: number[];
  order_version: number;
}

export interface ConflictResponse {
  message: string;
  current_state: {
    tasks: Task[];
    order_version: number;
  };
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface AuthResponse {
  user: User;
  token: string;
}
