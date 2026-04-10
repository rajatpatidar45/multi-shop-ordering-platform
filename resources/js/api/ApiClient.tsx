import React from "react";
import { API_BASE_URL } from "../helper/Constant";
import axios from "axios";


const API_HEADER = {
  Accept: 'application/json',
  'Content-Type': 'application/json',
  'Content-Transfer-Encoding': 'base64',
};

const axiosInstance = axios.create({
    baseURL:  API_BASE_URL,
    headers: API_HEADER,
    withCredentials: true,
    withXSRFToken: true,
});

const APIClient = {
    // ----------------------------- Legal Page API -----------------------------
    getLegalApi: async (shopId: string, pageType: string, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/legal-page?shop_id=${shopId}&type=${pageType}`;
            const response = await axiosInstance.get(url, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error fetching legal page:', error);
            throw error;
        }
    },

    getfetchsubcategory: async (shopId: string, categoryId: string, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/fetch-subcategory?shop_id=${shopId}&category_id=${categoryId}`;
            const response = await axiosInstance.get(url, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error fetching subcategories:', error);
            throw error;
        }
    },

    orderApi: async (data: any, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/order`;
            const response = await axiosInstance.post(url, data, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error creating order:', error);
            throw error;
        }
    },

    createCheckoutSessionApi: async (data: any, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/create-checkout-session`;
            const response = await axiosInstance.post(url, data, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error creating Stripe checkout session:', error);
            throw error;
        }
    },

    verifyCheckoutSessionApi: async (data: any, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/verify-checkout-session`;
            const response = await axiosInstance.post(url, data, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error verifying Stripe checkout session:', error);
            throw error;
        }
    },

    cancelCheckoutSessionApi: async (data: any, signal?: AbortSignal) => {
        try {
            const url = `${API_BASE_URL}/cancel-checkout-session`;
            const response = await axiosInstance.post(url, data, {
                headers: API_HEADER,
                signal: signal,
            });
            return response.data;
        } catch (error) {
            console.error('Error cancelling Stripe checkout session:', error);
            throw error;
        }
    }
}

export default APIClient;
