import { apiClient } from './client';

export const demoApi = {
  /**
   * Menjalankan skenario demo edge case (the 30% hard problem).
   * Endpoint: POST /api/demo/edge-case
   *
   * @returns {Promise<{ message: string, data: object }>}
   */
  runEdgeCase() {
    return apiClient('/demo/edge-case', {
      method: 'POST',
    });
  },
};
