import { apiClient } from './client';

export const publicCheckoutApi = {
  /**
   * Melakukan checkout publik dari katalog.
   * Endpoint: POST /api/public/checkout
   * @param {Array<{ product_id: number, quantity: number }>} items
   * @returns {Promise<{ message: string, data: { id: number, total: number, items: Array<object> } }>}
   */
  checkout(items) {
    return apiClient('/public/checkout', {
      method: 'POST',
      body: JSON.stringify({ items }),
    });
  },
};
