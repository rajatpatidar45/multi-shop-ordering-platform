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

const isRequestCanceled = (error: any): boolean => {
    return axios.isCancel(error) || error?.code === "ERR_CANCELED" || error?.name === "CanceledError";
};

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
            if (!isRequestCanceled(error)) {
                console.error('Error fetching legal page:', error);
            }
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
            if (!isRequestCanceled(error)) {
                console.error('Error fetching subcategories:', error);
            }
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
            if (!isRequestCanceled(error)) {
                console.error('Error creating order:', error);
            }
            throw error;
        }
    },

    verifyStripeCheckoutSession: async (
        data: { order_number: string; checkout_session_id: string },
        signal?: AbortSignal
    ) => {
        try {
            const url = `${API_BASE_URL}/stripe/checkout`;
            const response = await axiosInstance.post(url, data, {
                headers: API_HEADER,
                signal,
            });
            return response.data;
        } catch (error) {
            if (!isRequestCanceled(error)) {
                console.error('Error verifying Stripe checkout session:', error);
            }
            throw error;
        }
    },

    getOrderPaymentStatus: async (
        orderNumber: string,
        checkoutSessionId?: string,
        signal?: AbortSignal
    ) => {
        try {
            const encodedOrderNumber = encodeURIComponent(orderNumber);
            const params = new URLSearchParams();
            if (checkoutSessionId) {
                params.set("checkout_session_id", checkoutSessionId);
            }

            const query = params.toString();
            const url = `${API_BASE_URL}/stripe/success/${encodedOrderNumber}${query ? `?${query}` : ""}`;

            const response = await axiosInstance.get(url, {
                headers: API_HEADER,
                signal,
            });
            return response.data;
        } catch (error) {
            if (!isRequestCanceled(error)) {
                console.error('Error fetching order payment status:', error);
            }
            throw error;
        }
    },

    cancelStripePayment: async (
        orderNumber: string,
        signal?: AbortSignal
    ) => {
        try {
            const encodedOrderNumber = encodeURIComponent(orderNumber);
            const url = `${API_BASE_URL}/stripe/cancel-status/${encodedOrderNumber}`;

            const response = await axiosInstance.get(url, {
                headers: API_HEADER,
                signal,
            });
            return response.data;
        } catch (error) {
            if (!isRequestCanceled(error)) {
                console.error('Error cancelling Stripe payment:', error);
            }
            throw error;
        }
    },

    fallbackVerifyOrderPayment: async (
        orderNumber: string,
        signal?: AbortSignal
    ) => {
        try {
            const encodedOrderNumber = encodeURIComponent(orderNumber);
            const url = `${API_BASE_URL}/stripe/fallback-verify/${encodedOrderNumber}`;
            const response = await axiosInstance.post(url, {}, {
                headers: API_HEADER,
                signal,
            });
            return response.data;
        } catch (error) {
            if (!isRequestCanceled(error)) {
                console.error('Error running fallback Stripe verification:', error);
            }
            throw error;
        }
    },
}

export default APIClient;
